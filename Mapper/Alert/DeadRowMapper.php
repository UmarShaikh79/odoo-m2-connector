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

namespace MageTips\Odoo\Mapper\Alert;

use MageTips\Odoo\Data\Alert\DeadRow;
use MageTips\Odoo\System\Config\Source\AlertQueue;

/**
 * Turns a queue row into an alert row.
 *
 * @since 1.0.0
 */
class DeadRowMapper
{
    private const MAX_ERROR_LENGTH = 300;

    /**
     * Map one row.
     *
     * @param string $queue
     * @param array $row With "reference" and "last_error"
     * @return DeadRow
     */
    public function map(string $queue, array $row): DeadRow
    {
        $deadRow = new DeadRow();
        $deadRow->setType($this->getType($queue));
        $deadRow->setReference((string)($row['reference'] ?? ''));
        $deadRow->setError(mb_substr((string)($row['last_error'] ?? ''), 0, self::MAX_ERROR_LENGTH));

        return $deadRow;
    }

    /**
     * Get the readable name of what was exported.
     *
     * @param string $queue
     * @return string
     */
    private function getType(string $queue): string
    {
        if ($queue === AlertQueue::ORDERS) {
            return (string)__('Order');
        }

        if ($queue === AlertQueue::PRODUCTS) {
            return (string)__('Product');
        }

        return (string)__('Credit memo or cancellation');
    }
}
