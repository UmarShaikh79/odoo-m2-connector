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
 * Decides whether a saved order has to be cancelled in Odoo.
 *
 * @since 1.0.0
 */
class CancelOrderValidator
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

        if ($order->getState() !== Order::STATE_CANCELED) {
            return false;
        }

        return $this->config->isEnabled();
    }
}
