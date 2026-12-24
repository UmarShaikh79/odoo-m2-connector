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

namespace MageTips\Odoo\Validator\OrderSync;

use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Mapper\OrderSync\DecisionMapper;
use MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService;
use MageTips\Odoo\Service\Export\Order\ExportOrderService;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;

/**
 * An invoice posted in Odoo.
 *
 * @since 1.0.0
 */
class InvoiceValidator implements SituationValidatorInterface
{
    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decision;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService */
    private $expectedTotal;

    /**
     * @param \MageTips\Odoo\Mapper\OrderSync\DecisionMapper $decision
     * @param \MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService $expectedTotal
     */
    public function __construct(
        DecisionMapper $decision,
        GetExpectedTotalService $expectedTotal
    ) {
        $this->decision = $decision;
        $this->expectedTotal = $expectedTotal;
    }

    /**
     * @inheritdoc
     */
    public function validate(OrderInterface $order, OdooOrderSnapshot $snapshot): Decision
    {
        if ($order->getState() === Order::STATE_CANCELED) {
            return $this->decision->hold(__('Invoiced in Odoo, but cancelled in Magento'));
        }

        $total = $this->expectedTotal->execute($order);
        if ((float)$order->getTotalInvoiced() >= $total - ExportOrderService::TOTAL_TOLERANCE) {
            return $this->decision->ignore(__('Already invoiced in Magento'));
        }

        $difference = abs((float)$snapshot->getInvoicedTotal() - $total);
        if ($difference > ExportOrderService::TOTAL_TOLERANCE) {
            return $this->decision->hold(__('The Odoo invoices do not cover the order total'));
        }

        // Invoicing an online payment could charge the customer.
        if (!$order->getPayment()?->getMethodInstance()->isOffline()) {
            return $this->decision->hold(__('Online payment not captured yet: capture it by hand'));
        }

        if (!$order->canInvoice()) {
            return $this->decision->hold(__('Magento does not allow invoicing this order'));
        }

        if ($difference > 0.0001) {
            return $this->decision->tolerate(__('An invoice could be created, totals differ slightly'));
        }

        return $this->decision->apply(__('An invoice could be created'));
    }
}
