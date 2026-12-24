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
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface as Queue;

/**
 * Table of the changes to exported orders.
 *
 * @since 1.0.0
 */
class AdjustmentQueueResource extends AbstractDb
{
    private const TABLE = 'magetips_odoo_adjustment_queue';

    /**
     * Insert the row or set it back to pending.
     *
     * @param array $values
     * @return void
     */
    public function upsert(array $values): void
    {
        $row = $values + [
            'status' => Queue::PENDING,
            'attempts' => 0,
            'last_error' => null,
            'next_attempt_at' => null,
            'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ];
        $this->getConnection()->insertOnDuplicate($this->getMainTable(), $row);
    }

    /**
     * Change a due row to processing.
     *
     * @param int $id
     * @param int $staleMinutes
     * @return bool
     */
    public function claim(int $id, int $staleMinutes): bool
    {
        $values = [
            'status' => Queue::PROCESSING,
            'attempts' => new \Zend_Db_Expr('attempts + 1'),
            'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ];
        $condition = sprintf(
            "status = '%s' OR (status = '%s' AND next_attempt_at <= UTC_TIMESTAMP())"
            . " OR (status = '%s' AND updated_at < NOW() - INTERVAL %d MINUTE)",
            Queue::PENDING,
            Queue::RETRY,
            Queue::PROCESSING,
            $staleMinutes
        );
        $onlyIfDue = new \Zend_Db_Expr($condition);
        $where = ['entity_id = ?' => $id, $onlyIfDue];

        return (int)$this->getConnection()->update($this->getMainTable(), $values, $where) === 1;
    }

    /**
     * Read one row.
     *
     * @param int $id
     * @return array Empty if there is none
     */
    public function fetchById(int $id): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())->where('entity_id = ?', $id);

        return (array)($connection->fetchRow($select) ?: []);
    }

    /**
     * Read the row of one credit memo or order.
     *
     * @param string $type
     * @param int $sourceId
     * @return array Empty if there is none
     */
    public function fetchBySource(string $type, int $sourceId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())
            ->where('type = ?', $type)
            ->where('source_id = ?', $sourceId);

        return (array)($connection->fetchRow($select) ?: []);
    }

    /**
     * Update a row that is still processing.
     *
     * @param int $id
     * @param array $values
     * @return void
     */
    public function updateProcessing(int $id, array $values): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            $values,
            ['entity_id = ?' => $id, 'status = ?' => Queue::PROCESSING]
        );
    }

    /**
     * Set a dead row back to pending.
     *
     * @param int $id
     * @return bool
     */
    public function revive(int $id): bool
    {
        $values = ['status' => Queue::PENDING, 'attempts' => 0, 'last_error' => null];
        $where = ['entity_id = ?' => $id, 'status = ?' => Queue::DEAD];

        return (int)$this->getConnection()->update($this->getMainTable(), $values, $where) === 1;
    }

    /**
     * Find dead rows.
     *
     * @param int $limit
     * @return int[]
     */
    public function fetchDeadIds(int $limit): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable(), 'entity_id')
            ->where('status = ?', Queue::DEAD)
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Find rows that are due, and pending ones whose message seems lost.
     *
     * @param int $staleMinutes
     * @param int $limit
     * @return int[]
     */
    public function fetchDueIds(int $staleMinutes, int $limit): array
    {
        $condition = sprintf(
            "(status = '%s' AND updated_at < NOW() - INTERVAL %d MINUTE)"
            . " OR (status = '%s' AND next_attempt_at <= UTC_TIMESTAMP())"
            . " OR (status = '%s' AND updated_at < NOW() - INTERVAL %d MINUTE)",
            Queue::PENDING,
            $staleMinutes,
            Queue::RETRY,
            Queue::PROCESSING,
            $staleMinutes
        );
        $connection = $this->getConnection();
        $onlyIfDue = new \Zend_Db_Expr($condition);
        $select = $connection->select()->from($this->getMainTable(), 'entity_id')
            ->where($onlyIfDue)
            ->order('updated_at')
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(self::TABLE, 'entity_id');
    }
}
