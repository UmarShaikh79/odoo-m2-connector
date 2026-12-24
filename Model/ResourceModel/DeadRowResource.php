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

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use MageTips\Odoo\System\Config\Source\AlertQueue;

/**
 * Reads the rows that need a person: dead exports and held changes.
 *
 * @since 1.0.0
 */
class DeadRowResource
{
    /** Queue => table, name column, message column, state column, state that needs attention. */
    private const QUEUES = [
        AlertQueue::ORDERS => ['magetips_odoo_message_log', 'increment_id', 'last_error', 'status', 'dead'],
        AlertQueue::PRODUCTS => ['magetips_odoo_product_queue', 'sku', 'last_error', 'status', 'dead'],
        AlertQueue::ADJUSTMENTS => ['magetips_odoo_adjustment_queue', 'reference', 'last_error', 'status', 'dead'],
        AlertQueue::HELD_CHANGES => ['magetips_odoo_status_change', 'increment_id', 'reason', 'result', 'hold'],
    ];

    /** @var \Magento\Framework\App\ResourceConnection */
    private $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * Get the current database time, the clock the rows are stamped with.
     *
     * @return string
     */
    public function now(): string
    {
        return (string)$this->resource->getConnection()->fetchOne('SELECT CURRENT_TIMESTAMP');
    }

    /**
     * Count the rows that died in a period.
     *
     * @param string $queue
     * @param string $since Included
     * @param string $until Not included
     * @return int
     */
    public function count(string $queue, string $since, string $until): int
    {
        if (!isset(self::QUEUES[$queue])) {
            return 0;
        }

        $count = new \Zend_Db_Expr('COUNT(*)');
        $select = $this->select($queue, $since, $until)->columns(['total' => $count]);

        return (int)$this->resource->getConnection()->fetchOne($select);
    }

    /**
     * Read rows that died in a period, oldest first.
     *
     * @param string $queue
     * @param string $since Included
     * @param string $until Not included
     * @param int $limit
     * @return array Rows with "reference" and "last_error"
     */
    public function fetch(string $queue, string $since, string $until, int $limit): array
    {
        if (!isset(self::QUEUES[$queue])) {
            return [];
        }

        [, $name, $message] = self::QUEUES[$queue];
        $select = $this->select($queue, $since, $until)
            ->columns(['reference' => $name, 'last_error' => $message])
            ->order('updated_at')
            ->limit($limit);

        return $this->resource->getConnection()->fetchAll($select);
    }

    /**
     * Start a query for the dead rows of one queue, without columns.
     *
     * @param string $queue
     * @param string $since
     * @param string $until
     * @return Select
     */
    private function select(string $queue, string $since, string $until): Select
    {
        [$table, , , $stateColumn, $state] = self::QUEUES[$queue];

        return $this->resource->getConnection()->select()
            ->from($this->resource->getTableName($table), [])
            ->where("$stateColumn = ?", $state)
            ->where('updated_at >= ?', $since)
            ->where('updated_at < ?', $until);
    }
}
