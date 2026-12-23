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

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\CustomerIds;
use MageTips\Odoo\Data\Odoo\OrderLine;
use MageTips\Odoo\Data\Odoo\SaleOrder;

/**
 * Builds the Odoo sale order of a Magento order.
 *
 * @since 1.0.0
 */
class SaleOrderMapper
{
    /**
     * Map the order.
     *
     * @param OrderInterface $order
     * @param CustomerIds $customer
     * @param OrderLine[] $lines
     * @return SaleOrder
     */
    public function map(OrderInterface $order, CustomerIds $customer, array $lines): SaleOrder
    {
        $saleOrder = new SaleOrder();
        $saleOrder->setCustomer($customer);
        $saleOrder->setClientOrderRef((string)$order->getIncrementId());
        $saleOrder->setOrderLines($lines);

        return $saleOrder;
    }
}
