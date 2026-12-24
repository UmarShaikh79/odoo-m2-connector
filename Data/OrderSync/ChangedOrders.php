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

namespace MageTips\Odoo\Data\OrderSync;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * The sale orders that changed, and how far they were read.
 *
 * @since 1.0.0
 */
class ChangedOrders extends AbstractSimpleObject
{
    private const IDS = 'ids';
    private const ORDERCURSOR = 'orderCursor';
    private const INVOICECURSOR = 'invoiceCursor';

    /**
     * Get the sale order IDs.
     *
     * @return int[]|null
     */
    public function getIds(): ?array
    {
        return $this->_get(self::IDS);
    }

    /**
     * Set the sale order IDs.
     *
     * @param int[]|null $ids
     * @return void
     */
    public function setIds(?array $ids): void
    {
        $this->setData(self::IDS, $ids);
    }

    /**
     * Get the newest sale order change.
     *
     * @return string|null
     */
    public function getOrderCursor(): ?string
    {
        return $this->_get(self::ORDERCURSOR);
    }

    /**
     * Set the newest sale order change.
     *
     * @param string|null $orderCursor
     * @return void
     */
    public function setOrderCursor(?string $orderCursor): void
    {
        $this->setData(self::ORDERCURSOR, $orderCursor);
    }

    /**
     * Get the newest invoice change.
     *
     * @return string|null
     */
    public function getInvoiceCursor(): ?string
    {
        return $this->_get(self::INVOICECURSOR);
    }

    /**
     * Set the newest invoice change.
     *
     * @param string|null $invoiceCursor
     * @return void
     */
    public function setInvoiceCursor(?string $invoiceCursor): void
    {
        $this->setData(self::INVOICECURSOR, $invoiceCursor);
    }
}
