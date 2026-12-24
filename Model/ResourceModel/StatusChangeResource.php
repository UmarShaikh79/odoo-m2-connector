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
use MageTips\Odoo\System\Config\Source\ApplyState;
use MageTips\Odoo\System\Config\Source\SyncResult;

/**
 * Table of the order changes seen in Odoo.
 *
 * @since 1.0.0
 */
class StatusChangeResource extends AbstractDb
{
    private const TABLE = 'magetips_odoo_status_change';

    /**
     * Get the Magento orders that were exported as these sale orders.
     *
     * @param int[] $odooIds
     * @return array<int, int> Sale order ID => Magento order ID
     */
    public function fetchExportedOrders(array $odooIds): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable('magetips_odoo_message_log'), ['odoo_order_id', 'order_id'])
            ->where('odoo_order_id IN (?)', $odooIds);

        return array_map('intval', $connection->fetchPairs($select));
    }

    /**
     * Add the row of an order and situation, or update it.
     *
     * @param array $row
     * @return bool False if the same was already recorded
     */
    public function record(array $row): bool
    {
        return (bool)$this->getConnection()->insertOnDuplicate($this->getMainTable(), $row);
    }

    /**
     * Drop the row of a situation that is no longer true.
     *
     * @param int $orderId
     * @param string $situation
     * @return void
     */
    public function remove(int $orderId, string $situation): void
    {
        $this->getConnection()->delete(
            $this->getMainTable(),
            ['order_id = ?' => $orderId, 'situation = ?' => $situation]
        );
    }

    /**
     * Take the status away from the unwritten changes of all other situations.
     *
     * @param int $orderId
     * @param string $situation The one that now sets the status
     * @return void
     */
    public function clearOtherTargets(int $orderId, string $situation): void
    {
        $this->getConnection()->update($this->getMainTable(), ['target_status' => ''], [
            'order_id = ?' => $orderId,
            'situation != ?' => $situation,
            'apply_state IN (?)' => [ApplyState::WAITING, ApplyState::QUEUED, ApplyState::FAILED],
        ]);
    }

    /**
     * Record what an admin decided about a held change.
     *
     * @param int $id
     * @param string $result
     * @param string|null $applyState
     * @param string $user
     * @param string[] $fromStates Only rows in one of these states; empty for any
     * @return bool False if the row is no longer open
     */
    public function review(int $id, string $result, ?string $applyState, string $user, array $fromStates = []): bool
    {
        $values = [
            'result' => $result,
            'apply_state' => $applyState,
            'attempts' => 0,
            'reviewed_by' => $user,
            'reviewed_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ];
        $where = ['entity_id = ?' => $id, 'result = ?' => SyncResult::HOLD];
        if ($fromStates) {
            $where['apply_state IN (?)'] = $fromStates;
        }

        return (int)$this->getConnection()->update($this->getMainTable(), $values, $where) === 1;
    }

    /**
     * Give a change that failed to be written another chance.
     *
     * @param int $id
     * @return void
     */
    public function resetFailed(int $id): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            ['apply_state' => ApplyState::WAITING, 'attempts' => 0],
            ['entity_id = ?' => $id, 'apply_state = ?' => ApplyState::FAILED]
        );
    }

    /**
     * Read the row of one order and situation.
     *
     * @param int $orderId
     * @param string $situation
     * @return array Empty if there is none
     */
    public function fetchBySituation(int $orderId, string $situation): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())
            ->where('order_id = ?', $orderId)
            ->where('situation = ?', $situation);

        return (array)($connection->fetchRow($select) ?: []);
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
     * Take a queued row, so that only one consumer writes it.
     *
     * @param int $id
     * @return bool
     */
    public function claim(int $id): bool
    {
        $values = [
            'apply_state' => ApplyState::PROCESSING,
            'attempts' => new \Zend_Db_Expr('attempts + 1'),
            'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ];
        $where = ['entity_id = ?' => $id, 'apply_state = ?' => ApplyState::QUEUED];

        return (int)$this->getConnection()->update($this->getMainTable(), $values, $where) === 1;
    }

    /**
     * Update one row.
     *
     * @param int $id
     * @param array $values
     * @return void
     */
    public function updateById(int $id, array $values): void
    {
        $this->getConnection()->update($this->getMainTable(), $values, ['entity_id = ?' => $id]);
    }

    /**
     * Queue again the rows a consumer took and never finished.
     *
     * @param int $staleMinutes
     * @return void
     */
    public function releaseStale(int $staleMinutes): void
    {
        $abandoned = sprintf('updated_at < NOW() - INTERVAL %d MINUTE', $staleMinutes);
        $this->getConnection()->update(
            $this->getMainTable(),
            ['apply_state' => ApplyState::QUEUED],
            ['apply_state = ?' => ApplyState::PROCESSING, $abandoned]
        );
    }

    /**
     * Find the rows waiting for a consumer.
     *
     * @param int $limit
     * @return int[]
     */
    public function fetchQueuedIds(int $limit): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable(), 'entity_id')
            ->where('apply_state = ?', ApplyState::QUEUED)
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
