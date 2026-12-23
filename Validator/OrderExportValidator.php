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

namespace MageTips\Odoo\Validator;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\OrderValidationException;

/**
 * Checks an order before it is queued for export.
 *
 * @since 1.0.0
 */
class OrderExportValidator
{
    /**
     * Validate the order.
     *
     * @param OrderInterface $order
     * @return void
     * @throws OrderValidationException
     */
    public function validate(OrderInterface $order): void
    {
        $this->validateNumber($order);
        $this->validateEmail($order);
        $this->validateItems($order);
    }

    /**
     * The order number links the order to Odoo.
     *
     * @param OrderInterface $order
     * @return void
     * @throws OrderValidationException
     */
    private function validateNumber(OrderInterface $order): void
    {
        if (!empty($order->getIncrementId())) {
            return;
        }

        throw new OrderValidationException(__('Order has no order number'));
    }

    /**
     * The email identifies the customer in Odoo.
     *
     * @param OrderInterface $order
     * @return void
     * @throws OrderValidationException
     */
    private function validateEmail(OrderInterface $order): void
    {
        if (!empty($order->getCustomerEmail())) {
            return;
        }

        throw new OrderValidationException(__('Order has no customer email'));
    }

    /**
     * Odoo needs at least one line.
     *
     * @param OrderInterface $order
     * @return void
     * @throws OrderValidationException
     */
    private function validateItems(OrderInterface $order): void
    {
        if (!empty($order->getItems())) {
            return;
        }

        throw new OrderValidationException(__('Order has no exportable items'));
    }
}
