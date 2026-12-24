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

namespace MageTips\Odoo\Validator;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;

/**
 * Finds orders that must not be sent to Odoo as new sales.
 *
 * @since 1.0.0
 */
class StoppedOrderValidator
{
    private const STOPPED_STATES = [Order::STATE_CANCELED, Order::STATE_CLOSED];

    /**
     * Is the order cancelled, or closed because everything was refunded?
     *
     * @param OrderInterface $order
     * @return bool
     */
    public function isStopped(OrderInterface $order): bool
    {
        return in_array($order->getState(), self::STOPPED_STATES, true);
    }
}
