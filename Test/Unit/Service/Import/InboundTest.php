<?php
/**
 * MageTips_Odoo Module
 *
 * Copyright © 2026 Muhammad Umar. All rights reserved.
 * Licensed under the Open Software License (OSL 3.0).
 *
 * @category  MageTips
 * @package   MageTips_Odoo
 * @author    Muhammad Umar <umarshiekh619@gmail.com>
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */

declare(strict_types=1);

namespace MageTips\Odoo\Test\Unit\Service\Import;

use Magento\Framework\FlagManager;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\Data\InboundLogInterfaceFactory;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Data\InboundLog;
use MageTips\Odoo\Mapper\Import\PollResultMapper;
use MageTips\Odoo\Mapper\Inventory\StockProductMapper;
use MageTips\Odoo\Queue\Publisher\InboundPublisher;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Service\Import\Inventory\PollStockService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Odoo\ReadAllRecordsService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: Inbound.
 */
class InboundTest extends TestCase
{
    #[DataProvider('handled')]
    public function testOlderChangesNeverOverwriteNewerOnes(string $stored, string $status, bool $expected): void
    {
        $repository = $this->createStub(InboundLogRepositoryInterface::class);
        $repository->method('getByReference')->willReturn(
            new InboundLog(['odoo_write_date' => $stored, 'status' => $status])
        );
        $results = new InboundResultService($repository, $this->createStub(InboundLogInterfaceFactory::class));
        $this->assertSame($expected, $results->isHandled('stock', 'SKU', '2026-01-02 00:00:00'));
    }

    public static function handled(): array
    {
        return [
            'newer already failed' => ['2026-01-03 00:00:00', InboundLogInterface::FAILED, true],
            'same already applied' => ['2026-01-02 00:00:00', InboundLogInterface::APPLIED, true],
            'same failed, try again' => ['2026-01-02 00:00:00', InboundLogInterface::FAILED, false],
            'incoming is newer' => ['2026-01-01 00:00:00', InboundLogInterface::APPLIED, false],
        ];
    }

    public function testPollReadsEveryPage(): void
    {
        $quant = static fn (int $id) => ['product_id' => [$id, 'p'], 'write_date' => '2026-01-01 00:00:00'];
        $offsets = [];
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            function (string $model, string $method, array $query) use ($quant, &$offsets): array {
                if ($model === 'stock.quant') {
                    $offsets[] = $query['offset'];
                    return $query['offset'] === 0 ? [$quant(1), $quant(2)] : [$quant(3)];
                }
                return array_map(
                    static fn (int $id) => ['id' => $id, 'default_code' => 'SKU' . $id, 'qty_available' => 1],
                    $query['domain'][0][2]
                );
            }
        );
        $publisher = $this->createMock(InboundPublisher::class);
        $publisher->expects($this->exactly(3))->method('publish');

        (new PollStockService(
            $odoo,
            new ReadAllRecordsService($odoo),
            $this->createStub(InboundResultService::class),
            $this->createStub(FlagManager::class),
            $publisher,
            new StockProductMapper(),
            new PollResultMapper()
        ))->execute(2);
        $this->assertSame([0, 2], $offsets);
    }
}
