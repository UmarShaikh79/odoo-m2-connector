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

namespace MageTips\Odoo\Test\Unit\Service\Payload;

use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Api\Data\PayloadLogInterface;
use MageTips\Odoo\Api\Data\PayloadLogInterfaceFactory;
use MageTips\Odoo\Api\PayloadLogRepositoryInterface;
use MageTips\Odoo\Data\PayloadLog;
use MageTips\Odoo\Logger\PayloadMasker;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: StorePayloadService.
 */
class StorePayloadServiceTest extends TestCase
{
    public function testPersonalDataIsMaskedBeforeStoring(): void
    {
        $repository = $this->createMock(PayloadLogRepositoryInterface::class);
        $repository->expects($this->once())->method('save')->willReturnCallback(
            function (PayloadLogInterface $record): PayloadLogInterface {
                $this->assertStringNotContainsString('jane@example.test', $record->getPayload());
                $this->assertStringContainsString('000000001', $record->getPayload());
                return $record;
            }
        );

        $this->service(true, $repository)->execute(
            'export',
            'order',
            '000000001',
            'sale.order',
            ['client_order_ref' => '000000001', 'email' => 'jane@example.test']
        );
    }

    public function testNothingIsStoredWhenSwitchedOff(): void
    {
        $repository = $this->createMock(PayloadLogRepositoryInterface::class);
        $repository->expects($this->never())->method('save');

        $this->service(false, $repository)->execute('export', 'order', '1', 'sale.order', []);
    }

    public function testStorageProblemDoesNotStopTheExport(): void
    {
        $repository = $this->createMock(PayloadLogRepositoryInterface::class);
        $repository->expects($this->once())->method('save')->willThrowException(new \RuntimeException('db gone'));

        $this->service(true, $repository)->execute('export', 'order', '1', 'sale.order', []);
    }

    private function service(bool $enabled, PayloadLogRepositoryInterface $repository): StorePayloadService
    {
        $config = $this->createStub(Config::class);
        $config->method('isPayloadStorageEnabled')->willReturn($enabled);
        $factory = $this->createStub(PayloadLogInterfaceFactory::class);
        $factory->method('create')->willReturn(new PayloadLog());

        return new StorePayloadService(
            $config,
            new PayloadMasker(),
            $factory,
            $repository,
            new Json(),
            $this->createStub(LoggerInterface::class)
        );
    }
}
