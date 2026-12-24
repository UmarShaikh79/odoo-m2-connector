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

namespace MageTips\Odoo\Mapper\Creditmemo;

use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Data\Odoo\CreditLine;
use MageTips\Odoo\Exception\CreditmemoException;
use MageTips\Odoo\Mapper\Order\TaxPercentMapper;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;
use MageTips\Odoo\System\Config;

/**
 * Credit memo to credit note lines: products, shipping, discounts and adjustments.
 *
 * @since 1.0.0
 */
class CreditmemoLinesMapper
{
    /** @var \MageTips\Odoo\Service\Odoo\GetProductIdService */
    private $getProductId;

    /** @var \MageTips\Odoo\Service\Odoo\GetTaxService */
    private $getTax;

    /** @var \MageTips\Odoo\Mapper\Order\TaxPercentMapper */
    private $taxPercent;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param GetProductIdService $getProductId
     * @param GetTaxService $getTax
     * @param TaxPercentMapper $taxPercent
     * @param Config $config
     */
    public function __construct(
        GetProductIdService $getProductId,
        GetTaxService $getTax,
        TaxPercentMapper $taxPercent,
        Config $config
    ) {
        $this->getProductId = $getProductId;
        $this->getTax = $getTax;
        $this->taxPercent = $taxPercent;
        $this->config = $config;
    }

    /**
     * Map the credit memo.
     *
     * @param CreditmemoInterface $creditmemo
     * @param OrderInterface $order
     * @return CreditLine[]
     * @throws CreditmemoException
     */
    public function map(CreditmemoInterface $creditmemo, OrderInterface $order): array
    {
        $orderItems = [];
        foreach ($order->getItems() as $orderItem) {
            $orderItems[(int)$orderItem->getItemId()] = $orderItem;
        }

        $lines = [];
        $discounts = [];
        foreach ($creditmemo->getItems() as $item) {
            $orderItem = $orderItems[(int)$item->getOrderItemId()] ?? null;
            if (!$this->isExported($orderItem, (float)$item->getQty())) {
                continue;
            }

            $compensation = (float)$item->getDiscountTaxCompensationAmount();
            $discount = (float)$item->getDiscountAmount() - $compensation;
            $percent = $this->taxPercent->map($orderItem, (float)$orderItem->getDiscountAmount());
            $productId = $this->getProductId->execute((string)$item->getSku());
            $price = (float)$item->getPrice();
            $lines[] = $this->line($productId, (string)$item->getName(), (float)$item->getQty(), $price, $percent);
            $discounts = $this->addDiscount($discounts, $percent, $discount);
        }

        $shipping = (float)$creditmemo->getShippingAmount();
        if ($shipping > 0) {
            $percent = (float)$creditmemo->getShippingTaxAmount() / $shipping * 100;
            $productId = $this->getProductId->execute($this->config->getShippingSku());
            $name = (string)($order->getShippingDescription() ?: __('Shipping'));
            $lines[] = $this->line($productId, $name, 1.0, $shipping, $percent);
            $discounts = $this->addDiscount($discounts, $percent, $this->shippingDiscount($order, $shipping));
        }

        foreach ($discounts as [$percent, $amount]) {
            $productId = $this->getProductId->execute($this->config->getDiscountSku());
            $lines[] = $this->line($productId, (string)__('Discount'), 1.0, -round($amount, 2), $percent);
        }

        $lines = $this->addAdjustments($lines, $creditmemo);
        if (empty($lines)) {
            throw new CreditmemoException(__('Credit memo has nothing to send'));
        }

        return $lines;
    }

    /**
     * Is this a line of its own, as in the exported order?
     *
     * @param OrderItemInterface|null $orderItem
     * @param float $quantity
     * @return bool
     */
    private function isExported(?OrderItemInterface $orderItem, float $quantity): bool
    {
        if (!$orderItem) {
            return false;
        }

        if ($orderItem->getParentItemId()) {
            return false;
        }

        return $quantity > 0;
    }

    /**
     * Get the part of the shipping discount that belongs to the refunded shipping.
     *
     * @param OrderInterface $order
     * @param float $refunded
     * @return float
     */
    private function shippingDiscount(OrderInterface $order, float $refunded): float
    {
        $shipping = (float)$order->getShippingAmount();
        if ($shipping <= 0) {
            return 0.0;
        }

        $compensation = (float)$order->getShippingDiscountTaxCompensationAmount();
        $discount = (float)$order->getShippingDiscountAmount() - $compensation;

        return $discount * $refunded / $shipping;
    }

    /**
     * Add the adjustment refund and the adjustment fee. They carry no tax.
     *
     * @param CreditLine[] $lines
     * @param CreditmemoInterface $creditmemo
     * @return CreditLine[]
     */
    private function addAdjustments(array $lines, CreditmemoInterface $creditmemo): array
    {
        $refund = (float)$creditmemo->getAdjustmentPositive();
        if ($refund > 0) {
            $lines[] = $this->line(null, (string)__('Adjustment refund'), 1.0, $refund, 0.0);
        }

        $fee = (float)$creditmemo->getAdjustmentNegative();
        if ($fee > 0) {
            $lines[] = $this->line(null, (string)__('Adjustment fee'), 1.0, -$fee, 0.0);
        }

        return $lines;
    }

    /**
     * Build one line.
     *
     * @param int|null $productId
     * @param string $name
     * @param float $quantity
     * @param float $price
     * @param float $taxPercent
     * @return CreditLine
     */
    private function line(?int $productId, string $name, float $quantity, float $price, float $taxPercent): CreditLine
    {
        $taxes = $this->getTax->commandFor($taxPercent);

        $line = new CreditLine();
        $line->setProductId($productId);
        $line->setName($name);
        $line->setQuantity($quantity);
        $line->setPriceUnit($price);
        $line->setTaxIds($taxes);

        return $line;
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
