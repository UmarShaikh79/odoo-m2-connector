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
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(self::TABLE, 'entity_id');
    }
}
