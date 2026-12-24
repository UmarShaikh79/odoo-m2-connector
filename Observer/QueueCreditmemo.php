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
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Api\Data\CreditmemoInterface;
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;
use MageTips\Odoo\Data\Adjustment;
use MageTips\Odoo\Service\Export\Queue\QueueAdjustmentService;
use MageTips\Odoo\Validator\CreditmemoValidator;
use Psr\Log\LoggerInterface;

/**
 * Queues a saved credit memo.
 *
 * "Return to Stock" is not stored by Magento, so the returned items are kept here.
 *
 * @since 1.0.0
 */
class QueueCreditmemo implements ObserverInterface
{
    /** @var \MageTips\Odoo\Validator\CreditmemoValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Export\Queue\QueueAdjustmentService */
    private $queueAdjustment;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param CreditmemoValidator $validator
     * @param QueueAdjustmentService $queueAdjustment
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        CreditmemoValidator $validator,
        QueueAdjustmentService $queueAdjustment,
        Json $json,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->queueAdjustment = $queueAdjustment;
        $this->json = $json;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        if (!$this->validator->isValid($creditmemo)) {
            return;
        }

        try {
            $this->queueAdjustment->execute($this->toAdjustment($creditmemo));
        } catch (\Throwable $e) {
            $this->logger->error(
                'could not queue credit memo: ' . $e->getMessage(),
                ['creditmemo' => $creditmemo->getIncrementId()]
            );
        }
    }

    /**
     * Describe the credit memo for the queue.
     *
     * @param CreditmemoInterface $creditmemo
     * @return Adjustment
     */
    private function toAdjustment(CreditmemoInterface $creditmemo): Adjustment
    {
        $returned = $this->getReturnedItems($creditmemo);

        $adjustment = new Adjustment();
        $adjustment->setType(AdjustmentQueueRepositoryInterface::CREDITMEMO);
        $adjustment->setSourceId((int)$creditmemo->getEntityId());
        $adjustment->setOrderId((int)$creditmemo->getOrderId());
        $adjustment->setReference((string)$creditmemo->getIncrementId());
        // A credit memo is sent once, however often it is saved.
        $adjustment->setStateKey('created');
        $adjustment->setReturnItems($returned ? $this->json->serialize($returned) : null);

        return $adjustment;
    }

    /**
     * Get the items that go back to stock.
     *
     * @param CreditmemoInterface $creditmemo
     * @return float[] SKU => quantity
     */
    private function getReturnedItems(CreditmemoInterface $creditmemo): array
    {
        $returned = [];
        foreach ($creditmemo->getItems() as $item) {
            if (!$item->getBackToStock()) {
                continue;
            }

            // Children of configurable and bundle products: the parent carries the quantity.
            if ($item->getOrderItem()->getParentItemId()) {
                continue;
            }

            $sku = (string)$item->getSku();
            $quantity = $returned[$sku] ?? 0;
            $returned[$sku] = $quantity + (float)$item->getQty();
        }

        return $returned;
    }
}
