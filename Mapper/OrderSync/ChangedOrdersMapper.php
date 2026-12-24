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

namespace MageTips\Odoo\Mapper\OrderSync;

use MageTips\Odoo\Data\OrderSync\ChangedOrders;

/**
 * Builds the list of changed sale orders.
 *
 * @since 1.0.0
 */
class ChangedOrdersMapper
{
    /**
     * Map the values.
     *
     * @param int[] $ids
     * @param string $orderCursor
     * @param string $invoiceCursor
     * @return ChangedOrders
     */
    public function map(array $ids, string $orderCursor, string $invoiceCursor): ChangedOrders
    {
        $changed = new ChangedOrders();
        $changed->setIds($ids);
        $changed->setOrderCursor($orderCursor);
        $changed->setInvoiceCursor($invoiceCursor);

        return $changed;
    }
}
