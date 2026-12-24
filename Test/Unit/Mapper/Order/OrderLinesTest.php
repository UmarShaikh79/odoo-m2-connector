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

namespace MageTips\Odoo\Test\Unit\Mapper\Order;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use MageTips\Odoo\Exception\TaxException;
use MageTips\Odoo\Mapper\Order\DiscountLineMapper;
use MageTips\Odoo\Mapper\Order\OrderLinesMapper;
use MageTips\Odoo\Mapper\Order\ProductLineMapper;
use MageTips\Odoo\Mapper\Order\ShippingLineMapper;
use MageTips\Odoo\Mapper\Order\TaxPercentMapper;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: OrderLines.
 */
class OrderLinesTest extends TestCase
{
    private function odoo(): OdooClient
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(static fn (string $model): array => $model === 'account.tax'
            ? [
                ['id' => 5, 'amount' => 19.0, 'price_include' => false],
                ['id' => 6, 'amount' => 7.0, 'price_include' => true],
            ]
            : [42]);
        return $odoo;
    }

    private function resolver(array $map = []): GetTaxService
    {
        $config = $this->createStub(Config::class);
        $config->method('getTaxMap')->willReturn($map);
        return new GetTaxService($this->odoo(), $config);
    }

    public function testTaxIsMatchedByPercentAllowingForRounding(): void
    {
        $this->assertSame([[6, 0, [5]]], $this->resolver()->commandFor(19.19));
        $this->assertSame([[6, 0, []]], $this->resolver()->commandFor(0));
    }

    public function testMappingWins(): void
    {
        $this->assertSame([[6, 0, [9]]], $this->resolver(['19' => 9])->commandFor(19));
    }

    public function testPriceIncludedTaxIsNotUsed(): void
    {
        $this->expectException(TaxException::class);
        $this->resolver()->commandFor(7);
    }

    public function testShippingAndDiscountBecomeLines(): void
    {
        $item = $this->createStub(Item::class);
        $item->method('getSku')->willReturn('A');
        $item->method('getQtyOrdered')->willReturn(2.0);
        $item->method('getPrice')->willReturn(10.0);
        $item->method('getRowTotal')->willReturn(20.0);
        $item->method('getTaxPercent')->willReturn(19.0);
        $item->method('getDiscountAmount')->willReturn(2.0);
        $order = $this->createStub(Order::class);
        $order->method('getItems')->willReturn([$item]);
        $order->method('getShippingAmount')->willReturn(5.0);
        $order->method('getShippingTaxAmount')->willReturn(0.95);

        $config = $this->createStub(Config::class);
        $config->method('getShippingSku')->willReturn('SHIPPING');
        $config->method('getDiscountSku')->willReturn('DISCOUNT');
        $productId = new GetProductIdService($this->odoo());
        $taxes = $this->resolver();
        $mapper = new OrderLinesMapper(
            new ProductLineMapper($productId, $taxes, $this->createStub(ApplyMappingsService::class)),
            new ShippingLineMapper($productId, $taxes, $config),
            new DiscountLineMapper($productId, $taxes, $config),
            new TaxPercentMapper()
        );
        $lines = [];
        foreach ($mapper->map($order) as $line) {
            $lines[] = $line->__toArray();
        }

        $this->assertSame([10.0, 5.0, -2.0], array_column($lines, 'price_unit'));
        $this->assertSame([[6, 0, [5]]], $lines[1]['tax_ids']);
    }
}
