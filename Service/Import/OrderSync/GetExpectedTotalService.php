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

namespace MageTips\Odoo\Service\Import\OrderSync;

use Magento\Sales\Api\Data\OrderInterface;

/**
 * Works out what an order is worth after cancellations.
 *
 * @since 1.0.0
 */
class GetExpectedTotalService
{
    /**
     * Get the order total without the cancelled items.
     *
     * @param OrderInterface $order
     * @return float
     */
    public function execute(OrderInterface $order): float
    {
        return (float)$order->getGrandTotal() - (float)$order->getTotalCanceled();
    }
}
