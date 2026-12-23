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

use MageTips\Odoo\Exception\OrderValidationException;

/**
 * Checks an order message from the queue.
 *
 * @since 1.0.0
 */
class OrderMessageValidator
{
    /**
     * Validate a decoded queue message.
     *
     * @param array $data
     * @return void
     * @throws OrderValidationException
     */
    public function validate(array $data): void
    {
        if (!empty($data['order_id'])) {
            return;
        }

        throw new OrderValidationException(__('Queue message has no %1', 'order_id'));
    }
}
