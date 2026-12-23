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

use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use MageTips\Odoo\Service\Export\Inventory\ExportStockService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration test: changed source quantities are sent to Odoo once.
 *
 * @magentoAppArea adminhtml
 */
class StockExportTest extends AbstractOdooTestCase
{
    #[Config('magetips_odoo/general/stock_direction', 'magento_to_odoo', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testOnlyChangedQuantitiesAreSent(): void
    {
        $this->setQuantity(12);
        $this->odoo->answer('stock.warehouse.search_read', [['lot_stock_id' => [8, 'WH/Stock']]]);
        $this->odoo->answer('product.product.search', [41]);
        $this->odoo->answer('stock.quant.search', [4]);
        $this->odoo->answer('stock.quant.read', [['quantity' => 12]]);
        $service = $this->objectManager->create(ExportStockService::class);

        $this->sendAll($service);
        $written = array_column($this->odoo->getCalls('stock.quant.write'), 'vals');
        $this->assertContains(12.0, array_column($written, 'inventory_quantity'));
        $this->assertSame(0, $service->execute());

        $this->setQuantity(3);
        $this->odoo->answer('stock.quant.read', [['quantity' => 3]]);
        $this->assertSame(1, $service->execute());
    }

    #[Config('magetips_odoo/general/stock_direction', 'magento_to_odoo', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testUnknownSkuIsRememberedAndDoesNotRepeatAtOnce(): void
    {
        $this->setQuantity(5);
        $this->odoo->answer('stock.warehouse.search_read', [['lot_stock_id' => [8, 'WH/Stock']]]);
        $this->odoo->answer('product.product.search', []);
        $service = $this->objectManager->create(ExportStockService::class);

        $this->sendAll($service);

        $this->assertSame(0, $service->execute());
        $this->assertGreaterThan(0, $this->countRows('magetips_odoo_stock_sync'));
    }

    /**
     * The test install keeps source items of other fixtures, so send until nothing is left.
     */
    private function sendAll(ExportStockService $service): void
    {
        for ($run = 0; $run < 20; $run++) {
            if (!$service->execute()) {
                return;
            }
        }
    }

    private function setQuantity(float $quantity): void
    {
        $item = $this->objectManager->get(SourceItemInterfaceFactory::class)->create();
        $item->setSku('simple');
        $item->setSourceCode('default');
        $item->setQuantity($quantity);
        $item->setStatus(1);
        $this->objectManager->get(SourceItemsSaveInterface::class)->execute([$item]);
    }
}
