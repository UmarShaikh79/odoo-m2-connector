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

namespace MageTips\Odoo\Mapper\Payment;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\TenderLine;

/**
 * Turns the payment of an order into a tender line.
 *
 * Add your own for a payment method in di.xml, in the "paymentMappers" list of PaymentMapperPool.
 *
 * @api
 * @since 1.0.0
 */
interface PaymentMapperInterface
{
    /**
     * Map the payment.
     *
     * @param OrderInterface $order Has a payment
     * @return TenderLine
     */
    public function map(OrderInterface $order): TenderLine;
}
