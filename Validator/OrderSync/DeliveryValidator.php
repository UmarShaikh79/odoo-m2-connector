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
 * A delivery made in Odoo.
 *
 * @since 1.0.0
 */
class DeliveryValidator implements SituationValidatorInterface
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
            return $this->decision->hold(__('Delivered in Odoo, but cancelled in Magento'));
        }

        $isPartial = $snapshot->getDeliveryStatus() === 'partial';
        if ($isPartial && $order->hasShipments()) {
            return $this->decision->ignore(__('Magento already has a shipment'));
        }

        if (!$isPartial && !$order->canShip()) {
            return $this->decision->ignore(__('Nothing left to ship in Magento'));
        }

        return $this->decision->apply(__('A shipment could be created'));
    }
}
