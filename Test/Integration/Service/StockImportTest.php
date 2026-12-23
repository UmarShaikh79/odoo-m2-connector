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

namespace MageTips\Odoo\Test\Integration\Service;

use Magento\Framework\FlagManager;
use Magento\InventoryApi\Api\GetSourceItemsBySkuInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Mapper\Inventory\StockChangeMapper;
use MageTips\Odoo\Service\Import\Inventory\PollStockService;
use MageTips\Odoo\Service\Import\Inventory\RefreshStockService;
use MageTips\Odoo\Service\Import\Inventory\UpdateStockService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Stock changes from Odoo: poll, apply and remember.
 */
#[DbIsolation(true)]
class StockImportTest extends AbstractOdooTestCase
{
    public function testPollPublishesChangesAndMovesTheWatermark(): void
    {
        $this->odoo->answer('stock.quant.search_read', [
            ['product_id' => [1, 'P'], 'write_date' => '2026-01-02 10:00:00'],
        ]);
        $this->odoo->answer('product.product.search_read', [
            ['id' => 1, 'default_code' => 'simple', 'qty_available' => 7],
        ]);

        $result = $this->objectManager->create(PollStockService::class)->execute();

        $this->assertSame(['published' => 1, 'unchanged' => 0], $result->__toArray());
        $this->assertSame('simple', $this->inboundPublisher->getPublished()[0]['sku']);
        $flags = $this->objectManager->create(FlagManager::class);
        $this->assertSame('2026-01-02 10:00:00', $flags->getFlagData('magetips_odoo_cursor_stock'));
    }

    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testOdooQuantityIsWrittenAndOlderMessagesAreIgnored(): void
    {
        $this->apply('simple', 7, '2026-01-02 10:00:00');
        $this->apply('simple', 99, '2026-01-01 10:00:00');

        $this->assertSame(7.0, $this->quantity('simple'));
        $record = $this->objectManager->create(InboundLogRepositoryInterface::class)->getByReference('stock', 'simple');
        $this->assertSame(InboundLogInterface::APPLIED, $record->getStatus());
        $this->assertSame(1, $this->countRows('magetips_odoo_payload_log'));
    }

    public function testUnknownSkuIsSkipped(): void
    {
        $this->apply('odoo-only', 3, '2026-01-02 10:00:00');

        $record = $this
            ->objectManager->create(InboundLogRepositoryInterface::class)->getByReference('stock', 'odoo-only');
        $this->assertSame(InboundLogInterface::SKIPPED, $record->getStatus());
    }

    #[Config('magetips_odoo/general/stock_direction', 'odoo_to_magento', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testStockIsRefreshedFromOdoo(): void
    {
        $this->odoo->answer('product.product.search_read', [['default_code' => 'simple', 'qty_available' => 12]]);

        $this->objectManager->create(RefreshStockService::class)->execute(['simple']);

        $this->assertSame(12.0, $this->quantity('simple'));
    }

    private function apply(string $sku, float $quantity, string $writeDate): void
    {
        $message = ['sku' => $sku, 'qty' => $quantity, 'write_date' => $writeDate];
        $change = $this->objectManager->create(StockChangeMapper::class)->map($message);

        $this->objectManager->create(UpdateStockService::class)->execute($change, (string)json_encode($message));
    }

    private function quantity(string $sku): float
    {
        $items = $this->objectManager->create(GetSourceItemsBySkuInterface::class)->execute($sku);

        return (float)reset($items)->getQuantity();
    }
}
