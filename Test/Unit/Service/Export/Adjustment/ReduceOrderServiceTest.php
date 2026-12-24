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

namespace MageTips\Odoo\Test\Unit\Service\Export\Adjustment;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use MageTips\Odoo\Exception\OrderAdjustException;
use MageTips\Odoo\Mapper\Order\RemovedQuantityMapper;
use MageTips\Odoo\Mapper\Order\TaxPercentMapper;
use MageTips\Odoo\Service\Export\Adjustment\ReduceOrderService;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

class ReduceOrderServiceTest extends TestCase
{
    /** @var array[] */
    private array $written = [];

    public function testLineAndDiscountAreLoweredOnce(): void
    {
        $lines = [$this->line(1, 42, 3, 10.0), $this->line(2, 8, 1, -3.0)];

        $this->service($lines)->execute($this->order(), ['id' => 9]);

        $this->assertSame(
            [
                [[1], ['product_uom_qty' => 1.0, 'price_unit' => 10.0]],
                [[2], ['price_unit' => -1.0]],
            ],
            $this->written
        );
    }

    public function testLoweredOrderIsNotWrittenAgain(): void
    {
        $lines = [$this->line(1, 42, 1, 10.0), $this->line(2, 8, 1, -1.0)];

        $this->service($lines)->execute($this->order(), ['id' => 9]);

        $this->assertSame([], $this->written);
    }

    public function testDeliveredQuantityStopsEveryChange(): void
    {
        $lines = [$this->line(1, 42, 3, 10.0, 2)];

        $this->expectException(OrderAdjustException::class);

        $this->service($lines)->execute($this->order(), ['id' => 9]);
    }

    public function testRefundBeforeShippingLowersTheLine(): void
    {
        $order = $this->refundedOrder(0.0);

        $this->assertTrue($this->service([$this->line(1, 42, 3, 10.0)])->execute($order, ['id' => 9]));
        $this->assertSame([[[1], ['product_uom_qty' => 1.0, 'price_unit' => 10.0]]], $this->written);
    }

    public function testRefundOfDeliveredItemsKeepsTheLine(): void
    {
        $order = $this->refundedOrder(0.0);

        $this->assertFalse($this->service([$this->line(1, 42, 3, 10.0, 3)])->execute($order, ['id' => 9]));
        $this->assertSame([], $this->written);
    }

    private function refundedOrder(float $shipped): Order
    {
        $item = $this->createStub(Item::class);
        $item->method('getSku')->willReturn('SKU-1');
        $item->method('getQtyOrdered')->willReturn(3.0);
        $item->method('getQtyRefunded')->willReturn(2.0);
        $item->method('getQtyShipped')->willReturn($shipped);
        $order = $this->createStub(Order::class);
        $order->method('getItems')->willReturn([$item]);

        return $order;
    }

    private function line(int $id, int $product, float $quantity, float $price, float $delivered = 0): array
    {
        return [
            'id' => $id,
            'product_id' => [$product, 'x'],
            'product_uom_qty' => $quantity,
            'qty_delivered' => $delivered,
            'price_unit' => $price,
            'tax_ids' => [5],
        ];
    }

    private function order(): Order
    {
        $item = $this->createStub(Item::class);
        $item->method('getSku')->willReturn('SKU-1');
        $item->method('getQtyOrdered')->willReturn(3.0);
        $item->method('getQtyCanceled')->willReturn(2.0);
        $item->method('getDiscountAmount')->willReturn(3.0);
        $item->method('getTaxPercent')->willReturn(19.0);
        $order = $this->createStub(Order::class);
        $order->method('getItems')->willReturn([$item]);
        $order->method('getDiscountAmount')->willReturn(-3.0);

        return $order;
    }

    private function service(array $lines): ReduceOrderService
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(function (string $model, string $method, array $data) use ($lines) {
            if ($method === 'search_read') {
                return $lines;
            }

            $this->written[] = [$data['ids'], $data['vals']];

            return true;
        });
        $products = $this->createStub(GetProductIdService::class);
        $products->method('execute')->willReturnCallback(static fn (string $sku): int => $sku === 'SKU-1' ? 42 : 8);
        $taxes = $this->createStub(GetTaxService::class);
        $taxes->method('commandFor')->willReturn([[6, 0, [5]]]);
        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn(19);
        $config->method('getDiscountSku')->willReturn('DISCOUNT');
        $payloads = $this->createStub(StorePayloadService::class);

        return new ReduceOrderService(
            $odoo,
            $products,
            $taxes,
            new TaxPercentMapper(),
            $payloads,
            $config,
            new RemovedQuantityMapper()
        );
    }
}
