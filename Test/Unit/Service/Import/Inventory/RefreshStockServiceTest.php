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

namespace MageTips\Odoo\Test\Unit\Service\Import\Inventory;

use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use MageTips\Odoo\Service\Import\Inventory\RefreshStockService;
use MageTips\Odoo\Service\Import\Inventory\SaveSourceItemService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: RefreshStockService.
 */
class RefreshStockServiceTest extends TestCase
{
    private function refresher(OdooClient $odoo, SourceItemsSaveInterface $save, $item): RefreshStockService
    {
        $config = $this->createStub(Config::class);
        $config->method('isStockImportEnabled')->willReturn(true);
        $config->method('getSourceCode')->willReturn('default');
        $factory = $this->createStub(SourceItemInterfaceFactory::class);
        $factory->method('create')->willReturn($item);
        $saveItem = new SaveSourceItemService($config, $factory, $save);
        return new RefreshStockService($config, $odoo, $saveItem, $this->createStub(LoggerInterface::class));
    }

    public function testWritesOdooQuantity(): void
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturn([['default_code' => 'SKU-A', 'qty_available' => 25]]);
        $item = $this->createMock(SourceItemInterface::class);
        $item->expects($this->once())->method('setQuantity')->with(25.0);
        $save = $this->createMock(SourceItemsSaveInterface::class);
        $save->expects($this->once())->method('execute');

        $this->refresher($odoo, $save, $item)->execute(['SKU-A']);
    }

    public function testOdooOutageDoesNotFailTheShipment(): void
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willThrowException(new \RuntimeException('down'));
        $save = $this->createMock(SourceItemsSaveInterface::class);
        $save->expects($this->never())->method('execute');

        $this->refresher($odoo, $save, $this->createStub(SourceItemInterface::class))->execute(['SKU-A']);
    }
}
