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

namespace MageTips\Odoo\Mapper\Order;

use Magento\Sales\Api\Data\OrderItemInterface;

/**
 * Works out how much of an order item Odoo must no longer deliver.
 *
 * Follows Magento: a refund counts against shipped items first, the rest was never shipped.
 *
 * @since 1.0.0
 */
class RemovedQuantityMapper
{
    /**
     * Get the cancelled quantity plus the quantity refunded before it was shipped.
     *
     * @param OrderItemInterface $item
     * @param float $delivered Quantity Odoo has delivered; Magento may not know it yet
     * @return float
     */
    public function map(OrderItemInterface $item, float $delivered): float
    {
        $removed = (float)$item->getQtyCanceled() + $this->getUnshippedRefund($item, $delivered);

        return min((float)$item->getQtyOrdered(), $removed);
    }

    /**
     * Get the quantity refunded before it was shipped.
     *
     * @param OrderItemInterface $item
     * @param float $delivered
     * @return float
     */
    public function getUnshippedRefund(OrderItemInterface $item, float $delivered): float
    {
        // Nothing to ship, so the order in Odoo can stay as it is.
        if ($item->getIsVirtual()) {
            return 0.0;
        }

        $shipped = max((float)$item->getQtyShipped(), $delivered);

        return max(0.0, (float)$item->getQtyRefunded() - $shipped);
    }
}
