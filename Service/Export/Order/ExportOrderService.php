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

namespace MageTips\Odoo\Service\Export\Order;

use Magento\Framework\Phrase;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Mapper\Order\OrderLinesMapper;
use MageTips\Odoo\Mapper\Order\SaleOrderMapper;
use MageTips\Odoo\Mapper\Order\SaleOrderPayloadMapper;
use MageTips\Odoo\Service\Export\Customer\ResolveCustomerService;
use MageTips\Odoo\Service\Export\Payment\ExportPaymentService;
use MageTips\Odoo\Service\Export\Price\ResolvePricelistService;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Creates the Odoo sale order of a Magento order.
 *
 * Safe to call twice: it looks for the order in Odoo before creating it.
 *
 * @since 1.0.0
 */
class ExportOrderService
{
    /** Totals closer than this are treated as equal (cent rounding). */
    public const TOTAL_TOLERANCE = 0.05;

    /**
     * @var Phrase|null
     */
    private ?Phrase $warning = null;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Order\OrderLinesMapper */
    private $linesMapper;

    /** @var \MageTips\Odoo\Service\Export\Customer\ResolveCustomerService */
    private $resolveCustomer;

    /** @var \MageTips\Odoo\Mapper\Order\SaleOrderMapper */
    private $saleOrderMapper;

    /** @var \MageTips\Odoo\Mapper\Order\SaleOrderPayloadMapper */
    private $payloadMapper;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\Service\Mapping\ApplyMappingsService */
    private $applyMappings;

    /** @var \MageTips\Odoo\Service\Export\Payment\ExportPaymentService */
    private $exportPayment;

    /** @var \MageTips\Odoo\Service\Export\Price\ResolvePricelistService */
    private $resolvePricelist;

    /** @var \MageTips\Odoo\Service\Export\Order\ConfirmOrderService */
    private $confirmOrder;

    /**
     * @param OdooClient $odoo
     * @param OrderLinesMapper $linesMapper
     * @param ResolveCustomerService $resolveCustomer
     * @param SaleOrderMapper $saleOrderMapper
     * @param SaleOrderPayloadMapper $payloadMapper
     * @param StorePayloadService $storePayload
     * @param ApplyMappingsService $applyMappings
     * @param ExportPaymentService $exportPayment
     * @param ResolvePricelistService $resolvePricelist
     * @param ConfirmOrderService $confirmOrder
     */
    public function __construct(
        OdooClient $odoo,
        OrderLinesMapper $linesMapper,
        ResolveCustomerService $resolveCustomer,
        SaleOrderMapper $saleOrderMapper,
        SaleOrderPayloadMapper $payloadMapper,
        StorePayloadService $storePayload,
        ApplyMappingsService $applyMappings,
        ExportPaymentService $exportPayment,
        ResolvePricelistService $resolvePricelist,
        ConfirmOrderService $confirmOrder
    ) {
        $this->odoo = $odoo;
        $this->linesMapper = $linesMapper;
        $this->resolveCustomer = $resolveCustomer;
        $this->saleOrderMapper = $saleOrderMapper;
        $this->payloadMapper = $payloadMapper;
        $this->storePayload = $storePayload;
        $this->applyMappings = $applyMappings;
        $this->exportPayment = $exportPayment;
        $this->resolvePricelist = $resolvePricelist;
        $this->confirmOrder = $confirmOrder;
    }

    /**
     * Export one order.
     *
     * @param OrderInterface $order
     * @return int Odoo sale.order ID
     * @throws TransientException Try again later
     * @throws PermanentException A person has to fix something first
     */
    public function execute(OrderInterface $order): int
    {
        $this->warning = null;

        // A previous attempt may have created the order and then stopped before saving the result.
        $existingId = $this->findExisting((string)$order->getIncrementId());
        if ($existingId) {
            $this->exportPayment->execute($order, $existingId);
            $this->confirmOrder->execute($order, $existingId);

            return $existingId;
        }

        // Lines first: an unknown SKU must fail before a customer is created.
        $lines = $this->linesMapper->map($order);
        // Also before the customer: a missing required value must not leave a new customer behind.
        $mapped = $this->applyMappings->execute(MappingInterface::ORDER, $order, true);
        // Before the customer too: a currency that is off in Odoo stops the export.
        $pricelistId = $this->resolvePricelist->execute((string)$order->getOrderCurrencyCode());
        $customer = $this->resolveCustomer->execute($order);
        $saleOrder = $this->saleOrderMapper->map($order, $customer, $lines);
        $saleOrder->setPricelistId($pricelistId);

        $payload = array_merge($this->payloadMapper->map($saleOrder), $mapped);
        // Stored before sending, so a rejected payload can still be looked at.
        $this->storePayload->execute('export', 'order', (string)$order->getIncrementId(), 'sale.order', $payload);
        $created = $this->odoo->call('sale.order', 'create', ['vals_list' => [$payload]]);
        $id = (int)$created[0];
        $this->warning = $this->compareTotals($id, $order);
        // If this fails, the next attempt finds the order above and only writes the payment.
        $this->exportPayment->execute($order, $id);
        $this->confirmOrder->execute($order, $id);

        return $id;
    }

    /**
     * Get the warning of the last export.
     *
     * @return Phrase|null Set when the Odoo total differs from the Magento total
     */
    public function getWarning(): ?Phrase
    {
        return $this->warning;
    }

    /**
     * Find the Odoo order with this order number.
     *
     * @param string $reference
     * @return int 0 if there is none
     */
    private function findExisting(string $reference): int
    {
        $ids = $this->odoo->call('sale.order', 'search', [
            'domain' => [['client_order_ref', '=', $reference]],
            'limit' => 1,
        ]);

        return (int)($ids[0] ?? 0);
    }

    /**
     * Compare the Odoo total with the Magento total.
     *
     * @param int $odooId
     * @param OrderInterface $order
     * @return Phrase|null Warning text, or null if they match or cannot be read
     */
    private function compareTotals(int $odooId, OrderInterface $order): ?Phrase
    {
        try {
            $sale = $this->odoo->call('sale.order', 'read', ['ids' => [$odooId], 'fields' => ['amount_total']]);
        } catch (TransientException | PermanentException) {
            return null; // the order exists; a failed check must not fail the export
        }

        $odooTotal = (float)$sale[0]['amount_total'];
        $total = (float)$order->getGrandTotal();
        if (abs($odooTotal - $total) <= self::TOTAL_TOLERANCE) {
            return null;
        }

        return __(
            'Totals differ: Magento %1, Odoo %2',
            number_format($total, 2, '.', ''),
            number_format($odooTotal, 2, '.', '')
        );
    }
}
