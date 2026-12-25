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

namespace MageTips\Odoo\Test\Unit\Service\Export\Product;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Lock\LockManagerInterface;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Service\Export\Price\ExportPricesService;
use MageTips\Odoo\Service\Export\Product\Configurable\ExportConfigurableService;
use MageTips\Odoo\Service\Export\Product\Configurable\FindParentService;
use MageTips\Odoo\Service\Export\Product\ExportProductService;
use MageTips\Odoo\Service\Export\Product\RouteProductExportService;
use MageTips\Odoo\Service\Export\Queue\QueueProductService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: RouteProductExportService.
 */
class RouteProductExportServiceTest extends TestCase
{
    public function testAChildIsNotLookedUpWhileTheSettingIsOff(): void
    {
        $findParent = $this->createMock(FindParentService::class);
        $findParent->expects($this->never())->method('execute');
        $export = $this->createMock(ExportProductService::class);
        $export->expects($this->once())->method('execute')->willReturn(4);

        $this->service(false, $export, $findParent)->execute($this->product('simple'));
    }

    public function testAChildQueuesItsParentInstead(): void
    {
        $findParent = $this->createStub(FindParentService::class);
        $findParent->method('execute')->willReturn(8);
        $export = $this->createMock(ExportProductService::class);
        $export->expects($this->never())->method('execute');
        $queue = $this->createMock(QueueProductService::class);
        $queue->expects($this->once())->method('execute')->with(8, 'shirt');

        $this->service(true, $export, $findParent, $queue)->execute($this->product('simple'));
    }

    public function testSeparateChildrenAreNoted(): void
    {
        $configurable = $this->createStub(ExportConfigurableService::class);
        $configurable->method('execute')->willReturn(['shirt-red']);
        $export = $this->createStub(ExportProductService::class);
        $findParent = $this->createStub(FindParentService::class);
        $service = $this->service(true, $export, $findParent, null, $configurable);

        $note = $service->execute($this->product('configurable'));

        $this->assertStringContainsString('shirt-red', (string)$note);
    }

    private function product(string $type): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getTypeId')->willReturn($type);
        $product->method('getSku')->willReturn('shirt');
        $product->method('getId')->willReturn(5);

        return $product;
    }

    private function service(
        bool $enabled,
        ExportProductService $export,
        FindParentService $findParent,
        ?QueueProductService $queue = null,
        ?ExportConfigurableService $configurable = null
    ): RouteProductExportService {
        $config = $this->createStub(Config::class);
        $config->method('isConfigurableExportEnabled')->willReturn($enabled);
        $products = $this->createStub(ProductRepositoryInterface::class);
        $products->method('getById')->willReturn($this->product('configurable'));

        return new RouteProductExportService(
            $config,
            $export,
            $this->createStub(ExportPricesService::class),
            $this->lock(),
            $configurable ?? $this->createStub(ExportConfigurableService::class),
            $findParent,
            $products,
            $queue ?? $this->createStub(QueueProductService::class),
            $this->createStub(LoggerInterface::class)
        );
    }

    private function lock(): LockService
    {
        $manager = $this->createStub(LockManagerInterface::class);
        $manager->method('lock')->willReturn(true);

        return new LockService($manager);
    }
}
