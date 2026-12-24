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
 * Gets the tax rate of an order item.
 *
 * @since 1.0.0
 */
class TaxPercentMapper
{
    /**
     * Get the rate. Some items, such as dynamic bundles, have a tax amount but no rate, so it is worked out.
     *
     * @param OrderItemInterface $item
     * @param float $discount Discount without tax
     * @return float
     */
    public function map(OrderItemInterface $item, float $discount): float
    {
        $percent = (float)$item->getTaxPercent();
        if ($percent > 0) {
            return $percent;
        }

        $taxAmount = (float)$item->getTaxAmount();
        if ($taxAmount <= 0) {
            return $percent;
        }

        $net = (float)$item->getRowTotal() - $discount;
        if ($net <= 0) {
            return $percent;
        }

        return $taxAmount / $net * 100;
    }
}
