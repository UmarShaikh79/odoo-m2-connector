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
use MageTips\Odoo\System\Config;

/**
 * Checks whether a saved order has cancelled quantities but is not cancelled as a whole.
 *
 * @since 1.0.0
 */
class PartialCancelValidator
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(
        Config $config
    ) {
        $this->config = $config;
    }

    /**
     * Check the order.
     *
     * @param OrderInterface|null $order
     * @return bool
     */
    public function isValid(?OrderInterface $order): bool
    {
        if (!$order) {
            return false;
        }

        // A cancelled order is handled by the cancellation.
        if ($order->getState() === Order::STATE_CANCELED) {
            return false;
        }

        if ($this->getCanceledQuantity($order) <= 0) {
            return false;
        }

        return $this->config->isEnabled();
    }

    /**
     * Add up the cancelled quantity of the order.
     *
     * @param OrderInterface $order
     * @return float
     */
    public function getCanceledQuantity(OrderInterface $order): float
    {
        $quantity = 0.0;
        foreach ($order->getItems() ?? [] as $item) {
            if ($item->getParentItemId()) {
                continue;
            }

            $quantity += (float)$item->getQtyCanceled();
        }

        return $quantity;
    }
}
