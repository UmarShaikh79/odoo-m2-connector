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

namespace MageTips\Odoo\Service\Export\Adjustment;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Sales\Api\OrderRepositoryInterface;
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface as Queue;
use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Export\History\AddOrderNoteService;

/**
 * Sends one queued credit memo or partial cancellation and records the result.
 *
 * @since 1.0.0
 */
class ProcessAdjustmentService
{
    private const STALE_MINUTES = 10;

    /** @var \MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface */
    private $queue;

    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orders;

    /** @var \MageTips\Odoo\Api\MessageLogRepositoryInterface */
    private $orderLog;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\FindSaleOrderService */
    private $findSaleOrder;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\SendCreditmemoService */
    private $sendCreditmemo;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\SendPartialCancelService */
    private $sendPartialCancel;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\HandleAdjustmentFailureService */
    private $failure;

    /** @var \MageTips\Odoo\Service\Export\History\AddOrderNoteService */
    private $addNote;

    /**
     * @param Queue $queue
     * @param OrderRepositoryInterface $orders
     * @param MessageLogRepositoryInterface $orderLog
     * @param FindSaleOrderService $findSaleOrder
     * @param SendCreditmemoService $sendCreditmemo
     * @param SendPartialCancelService $sendPartialCancel
     * @param HandleAdjustmentFailureService $failure
     * @param AddOrderNoteService $addNote
     */
    public function __construct(
        Queue $queue,
        OrderRepositoryInterface $orders,
        MessageLogRepositoryInterface $orderLog,
        FindSaleOrderService $findSaleOrder,
        SendCreditmemoService $sendCreditmemo,
        SendPartialCancelService $sendPartialCancel,
        HandleAdjustmentFailureService $failure,
        AddOrderNoteService $addNote
    ) {
        $this->queue = $queue;
        $this->orders = $orders;
        $this->orderLog = $orderLog;
        $this->findSaleOrder = $findSaleOrder;
        $this->sendCreditmemo = $sendCreditmemo;
        $this->sendPartialCancel = $sendPartialCancel;
        $this->failure = $failure;
        $this->addNote = $addNote;
    }

    /**
     * Send one queue row.
     *
     * @param int $id
     * @return void
     */
    public function execute(int $id): void
    {
        // Done, parked, not due yet, or another consumer has it.
        if (!$this->queue->claim($id, self::STALE_MINUTES)) {
            return;
        }

        $adjustment = $this->queue->getById($id);
        try {
            $note = $this->send($adjustment);
        } catch (TransientException $e) {
            $this->failure->retry($adjustment, $e);

            return;
        } catch (PermanentException $e) {
            $this->failure->park($adjustment, $e);

            return;
        } catch (\Throwable $e) {
            $this->failure->park($adjustment, __('Unexpected: %1', $e->getMessage()));

            return;
        }

        $this->queue->finish($id, Queue::SUCCESS);
        $this->addNote->execute((int)$adjustment->getOrderId(), $note);
    }

    /**
     * Send the change to Odoo.
     *
     * @param AdjustmentInterface $adjustment
     * @return Phrase Text for the order history
     */
    private function send(AdjustmentInterface $adjustment): Phrase
    {
        $orderId = (int)$adjustment->getOrderId();
        // Cancelled or refunded before it was ever sent: Odoo has nothing to correct.
        if ($this->isCancelledInOdoo($orderId)) {
            return __('Nothing sent to Odoo: the order is cancelled there');
        }

        $order = $this->orders->get($orderId);
        $sale = $this->findSaleOrder->execute((string)$order->getIncrementId());
        if ($adjustment->getType() === Queue::CANCEL_ITEMS) {
            return $this->sendPartialCancel->execute($order, $sale);
        }

        return $this->sendCreditmemo->execute($adjustment, $order, $sale);
    }

    /**
     * Did the order export end as cancelled?
     *
     * @param int $orderId
     * @return bool
     */
    private function isCancelledInOdoo(int $orderId): bool
    {
        try {
            $record = $this->orderLog->getByOrderId($orderId);
        } catch (NoSuchEntityException) {
            return false;
        }

        return $record->getStatus() === MessageLogInterface::CANCELLED;
    }
}
