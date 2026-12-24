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

use Magento\Catalog\Model\Product\Type;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Database access of the sent stock quantities.
 *
 * @since 1.0.0
 */
class StockSyncResource extends AbstractDb
{
    private const TABLE = 'magetips_odoo_stock_sync';

    /**
     * Compare the source quantities of simple products with what was sent.
     *
     * @param string $sourceCode
     * @param string $location
     * @param int $limit
     * @return array<string, float>
     */
    public function fetchChanged(string $sourceCode, string $location, int $limit): array
    {
        $connection = $this->getConnection();
        $sent = $this->getMainTable();
        $condition = 'sent.sku IS NULL OR sent.quantity != item.quantity'
            . ' OR ' . $connection->quoteInto('sent.location != ?', $location)
            . ' OR (sent.last_error IS NOT NULL AND sent.updated_at < NOW() - INTERVAL 1 HOUR)';
        $onlyIfDue = new \Zend_Db_Expr($condition);
        $select = $connection->select()
            ->from(['item' => $this->getTable('inventory_source_item')], ['sku', 'quantity'])
            ->join(['product' => $this->getTable('catalog_product_entity')], 'product.sku = item.sku', [])
            ->joinLeft(['sent' => $sent], 'sent.sku = item.sku', [])
            ->where('item.source_code = ?', $sourceCode)
            ->where('product.type_id = ?', Type::TYPE_SIMPLE)
            ->where($onlyIfDue)
            ->order('item.sku')
            ->limit($limit);

        return array_map('floatval', $connection->fetchPairs($select));
    }

    /**
     * Insert or update one SKU.
     *
     * @param array $row
     * @return void
     */
    public function upsert(array $row): void
    {
        $row['updated_at'] = new \Zend_Db_Expr('CURRENT_TIMESTAMP');
        $this->getConnection()->insertOnDuplicate($this->getMainTable(), $row);
    }

    /**
     * Delete all rows.
     *
     * @return void
     */
    public function deleteAll(): void
    {
        $this->getConnection()->delete($this->getMainTable());
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(self::TABLE, 'entity_id');
    }
}
