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

namespace MageTips\Odoo\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Validator\CancelOrderValidator;
use Psr\Log\LoggerInterface;

/**
 * Queues the cancellation of an order for Odoo.
 *
 * @since 1.0.0
 */
class CancelOrder implements ObserverInterface
{
    /** @var \MageTips\Odoo\Validator\CancelOrderValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Export\Queue\OrderQueueService */
    private $queue;

    /** @var \MageTips\Odoo\Queue\Publisher\OrderExportPublisher */
    private $publisher;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param CancelOrderValidator $validator
     * @param OrderQueueService $queue
     * @param OrderExportPublisher $publisher
     * @param LoggerInterface $logger
     */
    public function __construct(
        CancelOrderValidator $validator,
        OrderQueueService $queue,
        OrderExportPublisher $publisher,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->queue = $queue;
        $this->publisher = $publisher;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        if (!$this->validator->isValid($order)) {
            return;
        }

        try {
            $this->queue((int)$order->getEntityId());
        } catch (\Throwable $e) {
            $this->logger->error(
                'could not queue cancellation: ' . $e->getMessage(),
                ['order' => $order->getIncrementId()]
            );
        }
    }

    /**
     * Remember the cancellation and publish it.
     *
     * @param int $orderId
     * @return void
     */
    private function queue(int $orderId): void
    {
        // Unknown orders and repeated saves of a cancelled order need no message.
        if (!$this->queue->requestCancel($orderId)) {
            return;
        }

        $this->publisher->publish($orderId);
    }
}
