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

namespace MageTips\Odoo\Test\Unit\Mapper\Creditmemo;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Item as CreditmemoItem;
use Magento\Sales\Model\Order\Item;
use MageTips\Odoo\Exception\CreditmemoException;
use MageTips\Odoo\Mapper\Creditmemo\CreditmemoLinesMapper;
use MageTips\Odoo\Mapper\Order\TaxPercentMapper;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

class CreditmemoLinesMapperTest extends TestCase
{
    public function testProductDiscountShippingAndFee(): void
    {
        $item = $this->createStub(CreditmemoItem::class);
        $item->method('getOrderItemId')->willReturn(1);
        $item->method('getQty')->willReturn(1.0);
        $item->method('getSku')->willReturn('SKU-1');
        $item->method('getName')->willReturn('Shirt');
        $item->method('getPrice')->willReturn(10.0);
        $item->method('getDiscountAmount')->willReturn(2.0);
        $creditmemo = $this->createStub(Creditmemo::class);
        $creditmemo->method('getItems')->willReturn([$item]);
        $creditmemo->method('getShippingAmount')->willReturn(5.0);
        $creditmemo->method('getAdjustmentNegative')->willReturn(1.0);

        $lines = $this->mapper()->map($creditmemo, $this->order());

        $amounts = [];
        foreach ($lines as $line) {
            $amounts[] = [$line->getName(), $line->getPriceUnit()];
        }

        $this->assertSame(
            [['Shirt', 10.0], ['Shipping', 5.0], ['Discount', -2.0], ['Adjustment fee', -1.0]],
            $amounts
        );
    }

    public function testEmptyCreditMemoIsRejected(): void
    {
        $creditmemo = $this->createStub(Creditmemo::class);
        $creditmemo->method('getItems')->willReturn([]);

        $this->expectException(CreditmemoException::class);

        $this->mapper()->map($creditmemo, $this->order());
    }

    private function order(): Order
    {
        $item = $this->createStub(Item::class);
        $item->method('getItemId')->willReturn(1);
        $item->method('getTaxPercent')->willReturn(19.0);
        $order = $this->createStub(Order::class);
        $order->method('getItems')->willReturn([$item]);

        return $order;
    }

    private function mapper(): CreditmemoLinesMapper
    {
        $products = $this->createStub(GetProductIdService::class);
        $products->method('execute')->willReturn(42);
        $taxes = $this->createStub(GetTaxService::class);
        $taxes->method('commandFor')->willReturn([[6, 0, [5]]]);

        return new CreditmemoLinesMapper($products, $taxes, new TaxPercentMapper(), $this->createStub(Config::class));
    }
}
