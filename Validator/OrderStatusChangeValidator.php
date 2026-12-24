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
 * Decides whether a saved order has just reached a status that is exported.
 *
 * Only a change of status counts, so editing an old order does not export it.
 *
 * @since 1.0.0
 */
class OrderStatusChangeValidator
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Validator\StoppedOrderValidator */
    private $stoppedOrder;

    /**
     * @param Config $config
     * @param StoppedOrderValidator $stoppedOrder
     */
    public function __construct(
        Config $config,
        StoppedOrderValidator $stoppedOrder
    ) {
        $this->config = $config;
        $this->stoppedOrder = $stoppedOrder;
    }

    /**
     * Check the order.
     *
     * @param OrderInterface|null $order
     * @return bool
     */
    public function isValid(?OrderInterface $order): bool
    {
        if (!$order instanceof Order) {
            return false;
        }

        // Cancellations have their own observer; a fully refunded order is not a new sale.
        if ($this->stoppedOrder->isStopped($order)) {
            return false;
        }

        if (!$order->dataHasChangedFor(OrderInterface::STATUS)) {
            return false;
        }

        if (!$this->config->isEnabled()) {
            return false;
        }

        return in_array($order->getStatus(), $this->config->getExportStatuses(), true);
    }
}
