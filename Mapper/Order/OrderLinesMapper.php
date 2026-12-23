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

namespace MageTips\Odoo\Mapper\Order;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Data\Odoo\OrderLine;
use MageTips\Odoo\Exception\OrderExportException;

/**
 * Maps a Magento order to Odoo order lines.
 *
 * All prices are sent without tax: one line per product, one for shipping,
 * and one negative line per tax rate for discounts.
 *
 * @since 1.0.0
 */
class OrderLinesMapper
{
    /** @var \MageTips\Odoo\Mapper\Order\ProductLineMapper */
    private $productLine;

    /** @var \MageTips\Odoo\Mapper\Order\ShippingLineMapper */
    private $shippingLine;

    /** @var \MageTips\Odoo\Mapper\Order\DiscountLineMapper */
    private $discountLine;

    /**
     * @param ProductLineMapper $productLine
     * @param ShippingLineMapper $shippingLine
     * @param DiscountLineMapper $discountLine
     */
    public function __construct(
        ProductLineMapper $productLine,
        ShippingLineMapper $shippingLine,
        DiscountLineMapper $discountLine
    ) {
        $this->productLine = $productLine;
        $this->shippingLine = $shippingLine;
        $this->discountLine = $discountLine;
    }

    /**
     * Map the order.
     *
     * @param OrderInterface $order
     * @return OrderLine[]
     * @throws OrderExportException
     */
    public function map(OrderInterface $order): array
    {
        $lines = [];
        $discounts = [];
        foreach ($order->getItems() as $item) {
            // Children of configurable and bundle products: the parent carries price and quantity.
            if ($item->getParentItemId()) {
                continue;
            }

            $discount = $this->itemDiscount($item);
            $percent = $this->itemTaxPercent($item, $discount);
            $lines[] = $this->productLine->map($order, $item, $percent);
            $discounts = $this->addDiscount($discounts, $percent, $discount);
        }

        if (empty($lines)) {
            throw new OrderExportException(__('Order has no exportable items'));
        }

        if ((float)$order->getShippingAmount() > 0) {
            $discount = $this->shippingDiscount($order);
            $percent = $this->shippingTaxPercent($order, $discount);
            $lines[] = $this->shippingLine->map($order, $percent);
            $discounts = $this->addDiscount($discounts, $percent, $discount);
        }

        foreach ($discounts as [$percent, $amount]) {
            $lines[] = $this->discountLine->map($order, $percent, $amount);
        }

        return $lines;
    }

    /**
     * Get the item discount without tax.
     *
     * @param OrderItemInterface $item
     * @return float
     */
    private function itemDiscount(OrderItemInterface $item): float
    {
        return (float)$item->getDiscountAmount() - (float)$item->getDiscountTaxCompensationAmount();
    }

    /**
     * Get the tax rate of an item.
     *
     * Some items, such as dynamic bundles, have a tax amount but no rate, so it is worked out.
     *
     * @param OrderItemInterface $item
     * @param float $discount
     * @return float
     */
    private function itemTaxPercent(OrderItemInterface $item, float $discount): float
    {
        $percent = (float)$item->getTaxPercent();
        if ($percent > 0) {
            return $percent;
        }

        $taxAmount = (float)$item->getTaxAmount();
        if ($taxAmount <= 0) {
            return $percent;
        }

        $net = (float)$item->getRowTotal() - $discount;
        if ($net <= 0) {
            return $percent;
        }

        return $taxAmount / $net * 100;
    }

    /**
     * Get the shipping discount without tax.
     *
     * @param OrderInterface $order
     * @return float
     */
    private function shippingDiscount(OrderInterface $order): float
    {
        $discount = (float)$order->getShippingDiscountAmount();
        $compensation = (float)$order->getShippingDiscountTaxCompensationAmount();

        return $discount - $compensation;
    }

    /**
     * Get the tax rate of the shipping costs.
     *
     * @param OrderInterface $order
     * @param float $discount
     * @return float
     */
    private function shippingTaxPercent(OrderInterface $order, float $discount): float
    {
        $net = (float)$order->getShippingAmount() - $discount;
        if ($net <= 0) {
            return 0.0;
        }

        return (float)$order->getShippingTaxAmount() / $net * 100;
    }

    /**
     * Add an amount to the discount of its tax rate.
     *
     * @param array $discounts Rate => [rate, amount]
     * @param float $percent
     * @param float $amount
     * @return array
     */
    private function addDiscount(array $discounts, float $percent, float $amount): array
    {
        if ($amount <= 0) {
            return $discounts;
        }

        $key = (string)round($percent);
        $total = $discounts[$key][1] ?? 0;
        $discounts[$key] = [$percent, $total + $amount];

        return $discounts;
    }
}
