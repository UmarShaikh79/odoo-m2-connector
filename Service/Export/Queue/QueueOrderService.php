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

namespace MageTips\Odoo\Service\Export\Queue;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\OrderValidationException;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\Validator\OrderExportValidator;
use Psr\Log\LoggerInterface;

/**
 * Registers, validates and publishes one order.
 *
 * @since 1.0.0
 */
class QueueOrderService
{
    /** @var \MageTips\Odoo\Service\Export\Queue\OrderQueueService */
    private $queue;

    /** @var \MageTips\Odoo\Queue\Publisher\OrderExportPublisher */
    private $publisher;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Validator\OrderExportValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /**
     * @param OrderQueueService $queue
     * @param OrderExportPublisher $publisher
     * @param LoggerInterface $logger
     * @param OrderExportValidator $validator
     * @param MessageFormatter $formatter
     */
    public function __construct(
        OrderQueueService $queue,
        OrderExportPublisher $publisher,
        LoggerInterface $logger,
        OrderExportValidator $validator,
        MessageFormatter $formatter
    ) {
        $this->queue = $queue;
        $this->publisher = $publisher;
        $this->logger = $logger;
        $this->validator = $validator;
        $this->formatter = $formatter;
    }

    /**
     * Queue the order for export.
     *
     * @param OrderInterface $order
     * @return void
     */
    public function execute(OrderInterface $order): void
    {
        $orderId = (int)$order->getEntityId();
        $incrementId = (string)$order->getIncrementId();
        // False means a duplicate event: the order is already registered.
        if (!$this->queue->register($orderId, $incrementId)) {
            return;
        }

        try {
            $this->validator->validate($order);
        } catch (OrderValidationException $e) {
            // Not published: it shows in the admin log, where it can be replayed once fixed.
            $this->queue->markDead($orderId, 0, $this->formatter->encode($e));
            $this->logger->error('order not queued: ' . $e->getLogMessage(), ['order' => $incrementId]);
            return;
        }

        $this->publisher->publish($orderId);
    }
}
