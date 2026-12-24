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
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;

/**
 * An order cancelled in Odoo.
 *
 * @since 1.0.0
 */
class CancelledValidator implements SituationValidatorInterface
{
    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decision;

    /**
     * @param \MageTips\Odoo\Mapper\OrderSync\DecisionMapper $decision
     */
    public function __construct(
        DecisionMapper $decision
    ) {
        $this->decision = $decision;
    }

    /**
     * @inheritdoc
     */
    public function validate(OrderInterface $order, OdooOrderSnapshot $snapshot): Decision
    {
        if ($order->getState() === Order::STATE_CANCELED) {
            return $this->decision->ignore(__('Already cancelled in Magento'));
        }

        if ((float)$order->getTotalInvoiced() > 0) {
            return $this->decision->hold(__('Cancelled in Odoo, but already invoiced in Magento'));
        }

        if ($order->hasShipments()) {
            return $this->decision->hold(__('Cancelled in Odoo, but already shipped in Magento'));
        }

        if (!$order->canCancel()) {
            return $this->decision->hold(__('Magento does not allow cancelling this order'));
        }

        return $this->decision->apply(__('The order could be cancelled'));
    }
}
