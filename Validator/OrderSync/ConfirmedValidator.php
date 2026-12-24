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
use MageTips\Odoo\System\Config;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;

/**
 * An order confirmed in Odoo.
 *
 * @since 1.0.0
 */
class ConfirmedValidator implements SituationValidatorInterface
{
    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decision;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param \MageTips\Odoo\Mapper\OrderSync\DecisionMapper $decision
     * @param \MageTips\Odoo\System\Config $config
     */
    public function __construct(
        DecisionMapper $decision,
        Config $config
    ) {
        $this->decision = $decision;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function validate(OrderInterface $order, OdooOrderSnapshot $snapshot): Decision
    {
        if ($order->getState() === Order::STATE_CANCELED) {
            return $this->decision->hold(__('Confirmed in Odoo, but cancelled in Magento'));
        }

        $method = (string)$order->getPayment()?->getMethod();
        if (in_array($method, $this->config->getConfirmPaymentMethods((int)$order->getStoreId()), true)) {
            return $this->decision->ignore(__('Confirmed by the connector itself'));
        }

        return $this->decision->apply(__('The confirmation could be noted on the order'));
    }
}
