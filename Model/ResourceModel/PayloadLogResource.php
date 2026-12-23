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
use MageTips\Odoo\Api\Data\PayloadLogInterface;

/**
 * Payload log table.
 *
 * @since 1.0.0
 */
class PayloadLogResource extends AbstractDb
{
    private const DELETE_BATCH = 1000;

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(PayloadLogInterface::TABLE_NAME, PayloadLogInterface::ENTITY_ID);
    }

    /**
     * Delete everything older than the given number of days.
     *
     * One batch at a time, so a large backlog never holds locks for long.
     *
     * @param int $days
     * @return int Deleted rows
     */
    public function deleteOlderThan(int $days): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), PayloadLogInterface::ENTITY_ID)
            ->where('created_at < NOW() - INTERVAL ? DAY', $days)
            ->limit(self::DELETE_BATCH);
        $deleted = 0;
        while (true) {
            $ids = $connection->fetchCol($select);
            if (empty($ids)) {
                return $deleted;
            }

            $deleted += (int)$connection->delete($this->getMainTable(), ['entity_id IN (?)' => $ids]);
        }
    }
}
