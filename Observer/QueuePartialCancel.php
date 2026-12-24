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
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;
use MageTips\Odoo\Data\Adjustment;
use MageTips\Odoo\Service\Export\Queue\QueueAdjustmentService;
use MageTips\Odoo\Validator\PartialCancelValidator;
use Psr\Log\LoggerInterface;

/**
 * Queues an order of which some quantities were cancelled.
 *
 * @since 1.0.0
 */
class QueuePartialCancel implements ObserverInterface
{
    /** @var \MageTips\Odoo\Validator\PartialCancelValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Export\Queue\QueueAdjustmentService */
    private $queueAdjustment;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param PartialCancelValidator $validator
     * @param QueueAdjustmentService $queueAdjustment
     * @param LoggerInterface $logger
     */
    public function __construct(
        PartialCancelValidator $validator,
        QueueAdjustmentService $queueAdjustment,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->queueAdjustment = $queueAdjustment;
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
            $this->queueAdjustment->execute($this->toAdjustment($order));
        } catch (\Throwable $e) {
            $this->logger->error(
                'could not queue partial cancellation: ' . $e->getMessage(),
                ['order' => $order->getIncrementId()]
            );
        }
    }

    /**
     * Describe the cancellation for the queue.
     *
     * @param OrderInterface $order
     * @return Adjustment
     */
    private function toAdjustment(OrderInterface $order): Adjustment
    {
        $canceled = $this->validator->getCanceledQuantity($order);

        $adjustment = new Adjustment();
        $adjustment->setType(AdjustmentQueueRepositoryInterface::CANCEL_ITEMS);
        $adjustment->setSourceId((int)$order->getEntityId());
        $adjustment->setOrderId((int)$order->getEntityId());
        $adjustment->setReference((string)$order->getIncrementId());
        // Sent again only when more is cancelled.
        $adjustment->setStateKey(number_format($canceled, 4, '.', ''));

        return $adjustment;
    }
}
