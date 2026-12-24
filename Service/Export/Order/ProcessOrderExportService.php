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

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;
use MageTips\Odoo\Service\Export\History\AddOrderNoteService;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\StoppedOrderValidator;
use Psr\Log\LoggerInterface;

/**
 * Handles one queued order: exports it, or cancels it in Odoo.
 *
 * @since 1.0.0
 */
class ProcessOrderExportService
{
    /** @var \MageTips\Odoo\Service\Export\Queue\OrderQueueService */
    private $queue;

    /** @var \MageTips\Odoo\Api\MessageLogRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Service\Export\Order\ExportOrderService */
    private $exportOrder;

    /** @var \MageTips\Odoo\Service\Export\Order\CancelOrderService */
    private $cancelOrder;

    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orders;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Export\Order\HandleExportFailureService */
    private $failure;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \MageTips\Odoo\Service\Export\History\AddOrderNoteService */
    private $addNote;

    /** @var \MageTips\Odoo\Validator\StoppedOrderValidator */
    private $stoppedOrder;

    /**
     * @param OrderQueueService $queue
     * @param MessageLogRepositoryInterface $repository
     * @param ExportOrderService $exportOrder
     * @param CancelOrderService $cancelOrder
     * @param OrderRepositoryInterface $orders
     * @param Config $config
     * @param HandleExportFailureService $failure
     * @param LoggerInterface $logger
     * @param MessageFormatter $formatter
     * @param AddOrderNoteService $addNote
     * @param StoppedOrderValidator $stoppedOrder
     */
    public function __construct(
        OrderQueueService $queue,
        MessageLogRepositoryInterface $repository,
        ExportOrderService $exportOrder,
        CancelOrderService $cancelOrder,
        OrderRepositoryInterface $orders,
        Config $config,
        HandleExportFailureService $failure,
        LoggerInterface $logger,
        MessageFormatter $formatter,
        AddOrderNoteService $addNote,
        StoppedOrderValidator $stoppedOrder
    ) {
        $this->queue = $queue;
        $this->repository = $repository;
        $this->exportOrder = $exportOrder;
        $this->cancelOrder = $cancelOrder;
        $this->orders = $orders;
        $this->config = $config;
        $this->failure = $failure;
        $this->logger = $logger;
        $this->formatter = $formatter;
        $this->addNote = $addNote;
        $this->stoppedOrder = $stoppedOrder;
    }

    /**
     * Process the order.
     *
     * @param int $orderId
     * @return void
     */
    public function execute(int $orderId): void
    {
        // Unknown, done, parked, not due yet, or another consumer has it.
        if (!$this->queue->claim($orderId)) {
            return;
        }

        $record = $this->repository->getByOrderId($orderId);
        $attempts = (int)$record->getAttempts();
        $delays = $this->config->getRetryDelays();
        if ($attempts > count($delays) + 1) {
            $this->failure->park($orderId, $attempts, __('Gave up: the consumer stopped during earlier attempts'));
            return;
        }

        // Also covers a cancellation the observer missed, for example while the connector was off.
        $isCancel = (bool)$record->getCancelRequested();
        if (!$isCancel) {
            $isCancel = $this->isStopped($orderId);
        }

        if ($isCancel) {
            $this->cancel($orderId, (string)$record->getIncrementId(), $attempts, $delays);
            return;
        }

        $this->export($orderId, (string)$record->getIncrementId(), $attempts, $delays);
    }

    /**
     * Is the order cancelled or closed in Magento?
     *
     * @param int $orderId
     * @return bool
     */
    private function isStopped(int $orderId): bool
    {
        try {
            $order = $this->orders->get($orderId);
        } catch (NoSuchEntityException) {
            // The export reports the missing order.
            return false;
        }

        return $this->stoppedOrder->isStopped($order);
    }

    /**
     * Export the order and record the result.
     *
     * @param int $orderId
     * @param string $number
     * @param int $attempts
     * @param int[] $delays
     * @return void
     */
    private function export(int $orderId, string $number, int $attempts, array $delays): void
    {
        try {
            $odooId = $this->exportOrder->execute($this->orders->get($orderId));
        } catch (TransientException $e) {
            $this->failure->retry($orderId, $attempts, $delays, $e, __('Gave up after retries: %1'));
            return;
        } catch (PermanentException $e) {
            $this->failure->park($orderId, $attempts, $e);
            return;
        } catch (\Throwable $e) {
            $this->failure->park($orderId, $attempts, __('Unexpected: %1', $e->getMessage()));
            $this->logger->error('unexpected failure', ['order' => $number, 'exception' => $e]);
            return;
        }

        // Outside the try: if saving fails, the row stays "processing" and is picked up again.
        // The export searches Odoo by order number first, so it will not be created twice.
        $this->recordSuccess($orderId, $number, $odooId, $attempts);
    }

    /**
     * Save the successful export.
     *
     * @param int $orderId
     * @param string $number
     * @param int $odooId
     * @param int $attempts
     * @return void
     */
    private function recordSuccess(int $orderId, string $number, int $odooId, int $attempts): void
    {
        $context = ['order' => $number, 'odoo_id' => $odooId, 'attempts' => $attempts];
        $warning = $this->exportOrder->getWarning();
        if (!$warning) {
            $this->queue->markSuccess($orderId, $odooId, $attempts);
            $this->addNote->execute($orderId, __('Exported to Odoo (ID %1)', $odooId));
            $this->logger->info('exported', $context);
            return;
        }

        $this->queue->markSuccess($orderId, $odooId, $attempts, $this->formatter->encode($warning));
        $this->logger->warning($this->formatter->english($warning), $context);
        $this->addNote->execute($orderId, __('Exported to Odoo (ID %1). %2', $odooId, $warning));
    }

    /**
     * Cancel the order in Odoo.
     *
     * @param int $orderId
     * @param string $number
     * @param int $attempts
     * @param int[] $delays
     * @return void
     */
    private function cancel(int $orderId, string $number, int $attempts, array $delays): void
    {
        try {
            $cancelled = $this->cancelOrder->execute($number);
        } catch (TransientException $e) {
            $this->failure->retry($orderId, $attempts, $delays, $e, __('Cancel gave up after retries: %1'));
            return;
        } catch (\Throwable $e) {
            $this->failure->park($orderId, $attempts, $e);
            $this->logger->error('cancel failed', ['order' => $number, 'exception' => $e]);
            return;
        }

        $this->queue->markCancelled($orderId, $attempts);
        // An order that was never sent has nothing to report.
        if ($cancelled) {
            $this->addNote->execute($orderId, __('Cancelled in Odoo'));
        }
    }
}
