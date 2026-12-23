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

namespace MageTips\Odoo\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use MageTips\Odoo\Api\Data\MessageLogInterface;

/**
 * Order log table.
 *
 * @since 1.0.0
 */
class MessageLogResource extends AbstractDb
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(MessageLogInterface::TABLE_NAME, MessageLogInterface::ENTITY_ID);
    }

    /**
     * Add an order unless it is already there.
     *
     * @param int $orderId
     * @param string $incrementId
     * @param string $status
     * @return bool True if inserted
     */
    public function insertOrder(int $orderId, string $incrementId, string $status): bool
    {
        try {
            $this->getConnection()->insert(
                $this->getMainTable(),
                ['order_id' => $orderId, 'increment_id' => $incrementId, 'status' => $status]
            );
        } catch (\Magento\Framework\DB\Adapter\DuplicateException) {
            return false; // the unique key on order_id: already registered
        }

        return true;
    }

    /**
     * Change one order row in a single query.
     *
     * @param int $orderId
     * @param array $data
     * @param array $where Extra conditions
     * @return int Changed rows
     */
    public function updateByOrderId(int $orderId, array $data, array $where = []): int
    {
        return (int)$this->getConnection()->update(
            $this->getMainTable(),
            $data,
            ['order_id = ?' => $orderId] + $where
        );
    }

    /**
     * Take an order for processing, in one query so that only one consumer can win.
     *
     * @param int $orderId
     * @param int $staleMinutes A "processing" order this old was abandoned
     * @return bool
     */
    public function claim(int $orderId, int $staleMinutes): bool
    {
        $due = $this->getDueCondition($staleMinutes);

        $nextAttempt = new \Zend_Db_Expr('attempts + 1');
        $now = new \Zend_Db_Expr('CURRENT_TIMESTAMP');
        $onlyIfDue = new \Zend_Db_Expr($due);

        return $this->updateByOrderId($orderId, [
            'status' => MessageLogInterface::PROCESSING,
            'attempts' => $nextAttempt,
            'updated_at' => $now,
        ], [$onlyIfDue]) === 1;
    }

    /**
     * Remember that the order was cancelled in Magento.
     *
     * @param int $orderId
     * @return bool False if unknown or already requested
     */
    public function requestCancel(int $orderId): bool
    {
        $busy = "status = '" . MessageLogInterface::PROCESSING . "'";

        $attempts = new \Zend_Db_Expr("IF($busy, attempts, 0)");
        $status = new \Zend_Db_Expr("IF($busy, status, '" . MessageLogInterface::PENDING . "')");

        return $this->updateByOrderId($orderId, [
            'cancel_requested' => 1,
            // MySQL applies these in order, so "attempts" must be worked out before "status" changes.
            'attempts' => $attempts,
            'status' => $status,
            'next_attempt_at' => null,
        ], ['cancel_requested = ?' => 0]) === 1;
    }

    /**
     * Record a successful export.
     *
     * @param int $orderId
     * @param int $odooOrderId
     * @param int $attempts
     * @param string|null $warning
     * @return void
     */
    public function markSuccess(int $orderId, int $odooOrderId, int $attempts, ?string $warning): void
    {
        // Cancelled while it was being exported: go round again, this time to cancel.
        $condition = sprintf(
            "IF(cancel_requested = 1, '%s', '%s')",
            MessageLogInterface::PENDING,
            MessageLogInterface::SUCCESS
        );
        $status = new \Zend_Db_Expr($condition);

        $this->updateByOrderId($orderId, [
            'status' => $status,
            'odoo_order_id' => $odooOrderId,
            'attempts' => $attempts,
            'last_error' => $warning,
            'next_attempt_at' => null,
        ]);
    }

    /**
     * Restart the waiting time of an order that was just published again.
     *
     * Only while it is still due: an order a consumer has meanwhile taken is left alone.
     *
     * @param int $orderId
     * @param int $staleMinutes
     * @return void
     */
    public function markQueued(int $orderId, int $staleMinutes): void
    {
        $now = new \Zend_Db_Expr('CURRENT_TIMESTAMP');
        $onlyIfDue = new \Zend_Db_Expr($this->getDueCondition($staleMinutes));

        $this->updateByOrderId($orderId, [
            'status' => MessageLogInterface::PENDING,
            'next_attempt_at' => null,
            'updated_at' => $now,
        ], [$onlyIfDue]);
    }

    /**
     * Get the SQL condition for an order that may be taken now.
     *
     * @param int $staleMinutes A "processing" order this old was abandoned
     * @return string
     */
    private function getDueCondition(int $staleMinutes): string
    {
        return sprintf(
            "status = '%s' OR (status = '%s' AND next_attempt_at <= UTC_TIMESTAMP())"
            . " OR (status = '%s' AND updated_at < NOW() - INTERVAL %d MINUTE)",
            MessageLogInterface::PENDING,
            MessageLogInterface::RETRY,
            MessageLogInterface::PROCESSING,
            $staleMinutes
        );
    }
}
