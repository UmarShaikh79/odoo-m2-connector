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

namespace MageTips\Odoo\Service\Import\OrderSync;

use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Service\Export\Order\ExportOrderService;
use MageTips\Odoo\System\Config\Source\OdooSituation;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Names what has happened to a sale order.
 *
 * @since 1.0.0
 */
class DetectSituationsService
{
    /** @var \MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService */
    private $expectedTotal;

    /**
     * @param GetExpectedTotalService $expectedTotal
     */
    public function __construct(GetExpectedTotalService $expectedTotal)
    {
        $this->expectedTotal = $expectedTotal;
    }

    /**
     * Get the situations that are true for the order, in the order they usually happen.
     *
     * @param OrderInterface $order
     * @param OdooOrderSnapshot $snapshot
     * @return string[]
     */
    public function execute(OrderInterface $order, OdooOrderSnapshot $snapshot): array
    {
        $state = $snapshot->getState();
        $isConfirmed = $state === 'sale';

        $checks = [
            OdooSituation::CONFIRMED => $isConfirmed,
            OdooSituation::PARTLY_DELIVERED => $isConfirmed && $snapshot->getDeliveryStatus() === 'partial',
            OdooSituation::DELIVERED => $isConfirmed && $snapshot->getDeliveryStatus() === 'full',
            OdooSituation::INVOICED => (float)$snapshot->getInvoicedTotal() > 0,
            OdooSituation::PARTLY_PAID => $snapshot->getPaymentState() === 'partial',
            OdooSituation::PAID => $snapshot->getPaymentState() === 'paid',
            OdooSituation::CREDIT_NOTE => (float)$snapshot->getCreditTotal() > 0,
            OdooSituation::CANCELLED => $state === 'cancel',
            OdooSituation::LINES_CHANGED => $isConfirmed && $this->isTotalChanged($order, $snapshot),
        ];

        return array_keys(array_filter($checks));
    }

    /**
     * Is the Odoo total something the connector cannot have caused?
     *
     * Items refunded before shipping are taken off the Odoo order, so it may be lower by up to the refunds.
     *
     * @param OrderInterface $order
     * @param OdooOrderSnapshot $snapshot
     * @return bool
     */
    private function isTotalChanged(OrderInterface $order, OdooOrderSnapshot $snapshot): bool
    {
        $highest = $this->expectedTotal->execute($order);
        $lowest = $highest - (float)$order->getTotalRefunded();
        $total = (float)$snapshot->getTotal();
        if ($total > $highest + ExportOrderService::TOTAL_TOLERANCE) {
            return true;
        }

        return $total < $lowest - ExportOrderService::TOTAL_TOLERANCE;
    }
}
