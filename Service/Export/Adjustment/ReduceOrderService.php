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

namespace MageTips\Odoo\Service\Export\Adjustment;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Exception\OrderAdjustException;
use MageTips\Odoo\Mapper\Order\RemovedQuantityMapper;
use MageTips\Odoo\Mapper\Order\TaxPercentMapper;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;

/**
 * Lowers the Odoo order to the quantities that are left after a partial cancellation.
 *
 * It works from the totals of the Magento order, so running it twice changes nothing.
 *
 * @since 1.0.0
 */
class ReduceOrderService
{
    /** The first version that calls the taxes of a line "tax_ids". Before it was "tax_id". */
    private const FIRST_TAX_IDS_VERSION = 19;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Odoo\GetProductIdService */
    private $getProductId;

    /** @var \MageTips\Odoo\Service\Odoo\GetTaxService */
    private $getTax;

    /** @var \MageTips\Odoo\Mapper\Order\TaxPercentMapper */
    private $taxPercent;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Mapper\Order\RemovedQuantityMapper */
    private $removedQuantity;

    /**
     * @param OdooClient $odoo
     * @param GetProductIdService $getProductId
     * @param GetTaxService $getTax
     * @param TaxPercentMapper $taxPercent
     * @param StorePayloadService $storePayload
     * @param Config $config
     * @param RemovedQuantityMapper $removedQuantity
     */
    public function __construct(
        OdooClient $odoo,
        GetProductIdService $getProductId,
        GetTaxService $getTax,
        TaxPercentMapper $taxPercent,
        StorePayloadService $storePayload,
        Config $config,
        RemovedQuantityMapper $removedQuantity
    ) {
        $this->odoo = $odoo;
        $this->getProductId = $getProductId;
        $this->getTax = $getTax;
        $this->taxPercent = $taxPercent;
        $this->storePayload = $storePayload;
        $this->config = $config;
        $this->removedQuantity = $removedQuantity;
    }

    /**
     * Lower the order lines.
     *
     * @param OrderInterface $order
     * @param array $sale Odoo sale order
     * @return bool True when something was changed
     * @throws OrderAdjustException Odoo has delivered more than is left
     */
    public function execute(OrderInterface $order, array $sale): bool
    {
        $taxField = $this->config->getOdooVersion() < self::FIRST_TAX_IDS_VERSION ? 'tax_id' : 'tax_ids';
        $lines = $this->odoo->call('sale.order.line', 'search_read', [
            'domain' => [['order_id', '=', (int)$sale['id']], ['display_type', '=', false]],
            'fields' => ['product_id', 'product_uom_qty', 'qty_delivered', 'price_unit', $taxField],
        ]);

        $delivered = $this->deliveredQuantities($lines);
        $changes = $this->productChanges($order, $lines, $delivered);
        $changes += $this->discountChanges($order, $lines, $taxField, $delivered);
        $changes += $this->shippingChanges($order, $lines, $delivered);
        if (empty($changes)) {
            return false;
        }

        $number = (string)$order->getIncrementId();
        $this->storePayload->execute('export', 'cancel_items', $number, 'sale.order.line', $changes);
        foreach ($changes as $lineId => $values) {
            $this->odoo->call('sale.order.line', 'write', ['ids' => [$lineId], 'vals' => $values]);
        }

        return true;
    }

    /**
     * New quantities of the products that had something cancelled.
     *
     * @param OrderInterface $order
     * @param array $lines
     * @param float[] $delivered Product ID => quantity delivered in Odoo
     * @return array Line ID => values
     * @throws OrderAdjustException
     */
    private function productChanges(OrderInterface $order, array $lines, array $delivered): array
    {
        $left = [];
        $lowered = [];
        foreach ($order->getItems() as $item) {
            if ($item->getParentItemId()) {
                continue;
            }

            $productId = $this->getProductId->execute((string)$item->getSku());
            $remaining = $left[$productId] ?? 0;
            $removed = $this->removedQuantity->map($item, $delivered[$productId] ?? 0.0);
            $left[$productId] = $remaining + (float)$item->getQtyOrdered() - $removed;
            if ($removed > 0) {
                $lowered[$productId] = true;
            }
        }

        $changes = [];
        foreach ($lines as $line) {
            $productId = (int)($line['product_id'][0] ?? 0);
            if (!isset($lowered[$productId])) {
                continue;
            }

            // The same product can be on several lines: fill them one after the other.
            $quantity = min((float)$line['product_uom_qty'], $left[$productId]);
            $left[$productId] -= $quantity;
            if ($quantity >= (float)$line['product_uom_qty']) {
                continue;
            }

            $this->assertNotDelivered($order, $line, $quantity);
            // The price is sent again, or Odoo takes it from the pricelist when the quantity changes.
            $changes[(int)$line['id']] = [
                'product_uom_qty' => $quantity,
                'price_unit' => (float)$line['price_unit'],
            ];
        }

        return $changes;
    }

    /**
     * Stop when Odoo has already sent more than is left.
     *
     * @param OrderInterface $order
     * @param array $line
     * @param float $quantity
     * @return void
     * @throws OrderAdjustException
     */
    private function assertNotDelivered(OrderInterface $order, array $line, float $quantity): void
    {
        if ((float)$line['qty_delivered'] <= $quantity) {
            return;
        }

        throw new OrderAdjustException(__(
            'Cannot lower order %1: Odoo has already delivered more than is left.',
            $order->getIncrementId()
        ));
    }

    /**
     * New amounts of the discount lines, matched by their tax.
     *
     * @param OrderInterface $order
     * @param array $lines
     * @param string $taxField
     * @param float[] $delivered Product ID => quantity delivered in Odoo
     * @return array Line ID => values
     */
    private function discountChanges(
        OrderInterface $order,
        array $lines,
        string $taxField,
        array $delivered
    ): array {
        if ((float)$order->getDiscountAmount() == 0.0) {
            return [];
        }

        $discountId = $this->getProductId->execute($this->config->getDiscountSku());
        $amounts = $this->remainingDiscounts($order, $delivered);
        $changes = [];
        foreach ($lines as $line) {
            if ((int)($line['product_id'][0] ?? 0) !== $discountId) {
                continue;
            }

            $key = $this->taxKey((array)$line[$taxField]);
            $amount = round($amounts[$key] ?? 0.0, 2);
            if (abs((float)$line['price_unit'] + $amount) < 0.005) {
                continue;
            }

            $changes[(int)$line['id']] = ['price_unit' => -$amount];
        }

        return $changes;
    }

    /**
     * Discount still valid per tax.
     *
     * @param OrderInterface $order
     * @param float[] $delivered Product ID => quantity delivered in Odoo
     * @return float[] Tax key => amount without tax
     */
    private function remainingDiscounts(OrderInterface $order, array $delivered): array
    {
        $amounts = [];
        foreach ($order->getItems() as $item) {
            if ($item->getParentItemId()) {
                continue;
            }

            $amounts = $this->addItemDiscount($amounts, $item, $delivered);
        }

        $shipping = (float)$order->getShippingAmount() - (float)$order->getShippingCanceled();
        $compensation = (float)$order->getShippingDiscountTaxCompensationAmount();
        $discount = (float)$order->getShippingDiscountAmount() - $compensation;
        if ($shipping <= 0) {
            return $amounts;
        }

        if ($this->isShippingRefunded($order, $delivered)) {
            return $amounts;
        }

        if ($discount <= 0) {
            return $amounts;
        }

        $net = (float)$order->getShippingAmount() - $discount;
        $percent = $net > 0 ? (float)$order->getShippingTaxAmount() / $net * 100 : 0.0;
        $key = $this->taxKey($this->getTax->commandFor($percent)[0][2]);
        $amounts[$key] = ($amounts[$key] ?? 0.0) + $discount;

        return $amounts;
    }

    /**
     * Add the part of one item's discount that belongs to the quantity left.
     *
     * @param float[] $amounts
     * @param OrderItemInterface $item
     * @param float[] $delivered Product ID => quantity delivered in Odoo
     * @return float[]
     */
    private function addItemDiscount(array $amounts, OrderItemInterface $item, array $delivered): array
    {
        $compensation = (float)$item->getDiscountTaxCompensationAmount();
        $discount = (float)$item->getDiscountAmount() - $compensation;
        $ordered = (float)$item->getQtyOrdered();
        if ($discount <= 0) {
            return $amounts;
        }

        if ($ordered <= 0) {
            return $amounts;
        }

        $percent = $this->taxPercent->map($item, $discount);
        $key = $this->taxKey($this->getTax->commandFor($percent)[0][2]);
        $productId = $this->getProductId->execute((string)$item->getSku());
        $removed = $this->removedQuantity->map($item, $delivered[$productId] ?? 0.0);
        $share = ($ordered - $removed) / $ordered;
        $amounts[$key] = ($amounts[$key] ?? 0.0) + $discount * $share;

        return $amounts;
    }

    /**
     * A comparable name for a list of tax IDs.
     *
     * @param array $taxIds
     * @return string
     */
    private function taxKey(array $taxIds): string
    {
        sort($taxIds);

        return implode(',', $taxIds);
    }

    /**
     * Remove the shipping line when the shipping costs were cancelled.
     *
     * @param OrderInterface $order
     * @param array $lines
     * @param float[] $delivered Product ID => quantity delivered in Odoo
     * @return array Line ID => values
     */
    private function shippingChanges(OrderInterface $order, array $lines, array $delivered): array
    {
        if (!$this->isShippingDropped($order, $delivered)) {
            return [];
        }

        $shippingId = $this->getProductId->execute($this->config->getShippingSku());
        $changes = [];
        foreach ($lines as $line) {
            if ((int)($line['product_id'][0] ?? 0) !== $shippingId) {
                continue;
            }

            if ((float)$line['product_uom_qty'] <= 0) {
                continue;
            }

            $changes[(int)$line['id']] = ['product_uom_qty' => 0.0, 'price_unit' => (float)$line['price_unit']];
        }

        return $changes;
    }

    /**
     * Count what Odoo has delivered per product.
     *
     * @param array $lines
     * @return float[] Product ID => quantity
     */
    private function deliveredQuantities(array $lines): array
    {
        $delivered = [];
        foreach ($lines as $line) {
            $productId = (int)($line['product_id'][0] ?? 0);
            $total = $delivered[$productId] ?? 0.0;
            $delivered[$productId] = $total + (float)$line['qty_delivered'];
        }

        return $delivered;
    }

    /**
     * Was shipping cancelled, or refunded before anything was sent?
     *
     * @param OrderInterface $order
     * @param float[] $delivered
     * @return bool
     */
    private function isShippingDropped(OrderInterface $order, array $delivered): bool
    {
        if ((float)$order->getShippingCanceled() > 0) {
            return true;
        }

        return $this->isShippingRefunded($order, $delivered);
    }

    /**
     * Was all of the shipping refunded before anything was sent?
     *
     * @param OrderInterface $order
     * @param float[] $delivered
     * @return bool
     */
    private function isShippingRefunded(OrderInterface $order, array $delivered): bool
    {
        $shipping = (float)$order->getShippingAmount();
        if ($shipping <= 0) {
            return false;
        }

        if ((float)$order->getShippingRefunded() < $shipping) {
            return false;
        }

        if (array_sum($delivered) > 0) {
            return false;
        }

        foreach ($order->getItems() as $item) {
            if ((float)$item->getQtyShipped() > 0) {
                return false;
            }
        }

        return true;
    }
}
