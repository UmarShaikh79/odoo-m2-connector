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
use MageTips\Odoo\System\Config;

/**
 * Decides whether a placed order has to be queued for Odoo.
 *
 * @since 1.0.0
 */
class PublishOrderValidator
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
        if (!$order) {
            return false;
        }

        if (!$order->getEntityId()) {
            return false;
        }

        if ($this->stoppedOrder->isStopped($order)) {
            return false;
        }

        if (!$this->config->isEnabled()) {
            return false;
        }

        $statuses = $this->config->getExportStatuses();
        if (empty($statuses)) {
            return true;
        }

        return in_array($order->getStatus(), $statuses, true);
    }
}
