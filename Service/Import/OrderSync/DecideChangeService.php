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

use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Mapper\OrderSync\DecisionMapper;
use MageTips\Odoo\Validator\OrderSync\SituationValidatorInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;

/**
 * Runs the checks of one situation.
 *
 * @since 1.0.0
 */
class DecideChangeService
{
    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decision;

    /** @var \MageTips\Odoo\Validator\OrderSync\SituationValidatorInterface[] */
    private $validators;

    /**
     * @param DecisionMapper $decision
     * @param SituationValidatorInterface[] $validators Situation => validator, set in di.xml
     */
    public function __construct(
        DecisionMapper $decision,
        array $validators = []
    ) {
        $this->decision = $decision;
        $this->validators = $validators;
    }

    /**
     * Decide what a situation means for the order.
     *
     * @param string $situation
     * @param OrderInterface $order
     * @param OdooOrderSnapshot $snapshot
     * @return Decision
     * @throws OrderSyncException
     */
    public function execute(string $situation, OrderInterface $order, OdooOrderSnapshot $snapshot): Decision
    {
        if (!isset($this->validators[$situation])) {
            throw new OrderSyncException(__('There is no check for the situation "%1"', $situation));
        }

        if ($order->getState() === Order::STATE_HOLDED) {
            return $this->decision->hold(__('The order is on hold in Magento'));
        }

        return $this->validators[$situation]->validate($order, $snapshot);
    }
}
