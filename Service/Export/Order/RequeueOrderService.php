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

use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use Psr\Log\LoggerInterface;

/**
 * Publishes orders that are due. Used by cron and the command line.
 *
 * @since 1.0.0
 */
class RequeueOrderService
{
    /** @var \MageTips\Odoo\Service\Export\Queue\OrderQueueService */
    private $queue;

    /** @var \MageTips\Odoo\Queue\Publisher\OrderExportPublisher */
    private $publisher;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param OrderQueueService $queue
     * @param OrderExportPublisher $publisher
     * @param LoggerInterface $logger
     */
    public function __construct(
        OrderQueueService $queue,
        OrderExportPublisher $publisher,
        LoggerInterface $logger
    ) {
        $this->queue = $queue;
        $this->publisher = $publisher;
        $this->logger = $logger;
    }

    /**
     * Publish pending orders, due retries and abandoned ones.
     *
     * @return int
     */
    public function execute(): int
    {
        $published = 0;
        foreach ($this->queue->getDue() as $order) {
            try {
                $this->publisher->publish((int)$order->getOrderId());
                $this->queue->markQueued((int)$order->getOrderId());
                $published++;
            } catch (\Throwable $e) {
                $this->logger->error(
                    'publish failed: ' . $e->getMessage(),
                    ['order' => $order->getIncrementId()]
                );
            }
        }
        return $published;
    }
}
