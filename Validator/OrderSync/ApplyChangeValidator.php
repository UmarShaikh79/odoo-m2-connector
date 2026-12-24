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

use Magento\Framework\Phrase;
use Magento\Sales\Model\Order;

/**
 * Checks that an order may be updated right now.
 *
 * @since 1.0.0
 */
class ApplyChangeValidator
{
    /**
     * Find what stops the order from being updated.
     *
     * @param Order $order
     * @param string $status Empty when only a comment is written
     * @return Phrase|null Null when nothing stops it
     */
    public function validate(Order $order, string $status): ?Phrase
    {
        $state = (string)$order->getState();
        if ($state === Order::STATE_HOLDED) {
            return __('The order is on hold in Magento');
        }

        if ($state === Order::STATE_CLOSED) {
            return __('The order is closed in Magento');
        }

        if ($status === '') {
            return null;
        }

        if (!array_key_exists($status, $order->getConfig()->getStateStatuses($state))) {
            return __('The status "%1" does not belong to the order state "%2"', $status, $state);
        }

        return null;
    }
}
