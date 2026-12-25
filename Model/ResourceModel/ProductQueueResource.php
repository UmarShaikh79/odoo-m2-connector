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
use MageTips\Odoo\Api\ProductQueueRepositoryInterface as Queue;

/**
 * Database access of the product export queue.
 *
 * @since 1.0.0
 */
class ProductQueueResource extends AbstractDb
{
    private const TABLE = 'magetips_odoo_product_queue';

    /**
     * Insert the row or set it back to pending.
     *
     * @param int $productId
     * @param string $sku
     * @return void
     */
    public function upsert(int $productId, string $sku): void
    {
        $row = [
            'product_id' => $productId,
            'sku' => $sku,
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
     * @param int $productId
     * @param int $staleMinutes
     * @return bool
     */
    public function claim(int $productId, int $staleMinutes): bool
    {
        $values = [
            'status' => Queue::PROCESSING,
            'attempts' => new \Zend_Db_Expr('attempts + 1'),
            'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ];
        $where = [
            'product_id = ?' => $productId,
            new \Zend_Db_Expr($this->getDueCondition($staleMinutes)),
        ];

        return (int)$this->getConnection()->update($this->getMainTable(), $values, $where) === 1;
    }

    /**
     * Read one row.
     *
     * @param int $productId
     * @return array Empty if there is none
     */
    public function fetchByProductId(int $productId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())->where('product_id = ?', $productId);

        return (array)($connection->fetchRow($select) ?: []);
    }

    /**
     * Update a row that is still processing.
     *
     * @param int $productId
     * @param array $values
     * @return void
     */
    public function updateProcessing(int $productId, array $values): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            $values,
            ['product_id = ?' => $productId, 'status = ?' => Queue::PROCESSING]
        );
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
        $select = $connection->select()->from($this->getMainTable(), 'product_id')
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

    /**
     * Rows a consumer may take.
     *
     * @param int $staleMinutes
     * @return string
     */
    private function getDueCondition(int $staleMinutes): string
    {
        return sprintf(
            "status = '%s' OR (status = '%s' AND next_attempt_at <= UTC_TIMESTAMP())"
            . " OR (status = '%s' AND updated_at < NOW() - INTERVAL %d MINUTE)",
            Queue::PENDING,
            Queue::RETRY,
            Queue::PROCESSING,
            $staleMinutes
        );
    }

    /**
     * Keep the Odoo template of a product.
     *
     * @param int $productId
     * @param int $templateId
     * @return void
     */
    public function saveOdooTemplateId(int $productId, int $templateId): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            ['odoo_template_id' => $templateId],
            ['product_id = ?' => $productId]
        );
    }
}
