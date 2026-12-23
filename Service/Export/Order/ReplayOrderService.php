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

namespace MageTips\Odoo\Service\Export\Order;

use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;

/**
 * Puts a dead export back on the queue.
 *
 * @since 1.0.0
 */
class ReplayOrderService
{
    /** @var \MageTips\Odoo\Service\Export\Queue\OrderQueueService */
    private $queue;

    /** @var \MageTips\Odoo\Queue\Publisher\OrderExportPublisher */
    private $publisher;

    /**
     * @param OrderQueueService $queue
     * @param OrderExportPublisher $publisher
     */
    public function __construct(
        OrderQueueService $queue,
        OrderExportPublisher $publisher
    ) {
        $this->queue = $queue;
        $this->publisher = $publisher;
    }

    /**
     * Replay one row. Returns false if the broker is unreachable and the row waits as "pending".
     *
     * @param MessageLogInterface $order
     * @return bool
     */
    public function replay(MessageLogInterface $order): bool
    {
        $this->queue->resetForReplay((int)$order->getOrderId());
        try {
            $this->publisher->publish((int)$order->getOrderId());
            return true;
        } catch (\Throwable) {
            return false; // stays pending, picked up by magetips:odoo:requeue
        }
    }
}
