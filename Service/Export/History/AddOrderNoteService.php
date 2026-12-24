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

namespace MageTips\Odoo\Service\Export\History;

use Magento\Framework\Phrase;
use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\OrderStatusHistoryRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Adds an admin-only note to the history of a Magento order.
 *
 * Only the history row is saved, never the order, so no order observer runs again.
 *
 * @since 1.0.0
 */
class AddOrderNoteService
{
    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orders;

    /** @var \Magento\Sales\Api\OrderStatusHistoryRepositoryInterface */
    private $histories;

    /** @var \Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory */
    private $historyFactory;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param OrderRepositoryInterface $orders
     * @param OrderStatusHistoryRepositoryInterface $histories
     * @param OrderStatusHistoryInterfaceFactory $historyFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        OrderRepositoryInterface $orders,
        OrderStatusHistoryRepositoryInterface $histories,
        OrderStatusHistoryInterfaceFactory $historyFactory,
        LoggerInterface $logger
    ) {
        $this->orders = $orders;
        $this->histories = $histories;
        $this->historyFactory = $historyFactory;
        $this->logger = $logger;
    }

    /**
     * Add the note. A failure is logged and never stops the export.
     *
     * @param int $orderId
     * @param Phrase $note
     * @return void
     */
    public function execute(int $orderId, Phrase $note): void
    {
        try {
            $order = $this->orders->get($orderId);

            $history = $this->historyFactory->create();
            $history->setParentId($orderId);
            $history->setEntityName('order');
            $history->setStatus($order->getStatus());
            $history->setComment((string)$note);
            $history->setIsVisibleOnFront(0);
            $history->setIsCustomerNotified(0);

            $this->histories->save($history);
        } catch (\Throwable $e) {
            $this->logger->warning('order note not saved: ' . $e->getMessage(), ['order_id' => $orderId]);
        }
    }
}
