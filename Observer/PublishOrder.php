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
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Service\Export\Queue\QueueOrderService;
use MageTips\Odoo\Validator\PublishOrderValidator;
use Psr\Log\LoggerInterface;

/**
 * Queues a newly placed order for export.
 *
 * @since 1.0.0
 */
class PublishOrder implements ObserverInterface
{
    /** @var \MageTips\Odoo\Validator\PublishOrderValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Export\Queue\QueueOrderService */
    private $queueOrder;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param PublishOrderValidator $validator
     * @param QueueOrderService $queueOrder
     * @param LoggerInterface $logger
     */
    public function __construct(
        PublishOrderValidator $validator,
        QueueOrderService $queueOrder,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->queueOrder = $queueOrder;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        // Multishipping checkout sends "orders", everything else sends "order".
        $orders = $event->getData('orders') ?: [$event->getData('order')];
        foreach ($orders as $order) {
            $this->handleSafely($order);
        }
    }

    /**
     * The customer has already paid, so an ERP problem must not show them an error.
     *
     * @param OrderInterface|null $order
     * @return void
     */
    private function handleSafely(?OrderInterface $order): void
    {
        try {
            if (!$this->validator->isValid($order)) {
                return;
            }

            $this->queueOrder->execute($order);
        } catch (\Throwable $e) {
            $this->logger->error(
                'could not queue order: ' . $e->getMessage(),
                ['order' => $order?->getIncrementId()]
            );
        }
    }
}
