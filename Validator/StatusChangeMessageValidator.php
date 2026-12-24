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

use MageTips\Odoo\Exception\OrderSyncException;

/**
 * Checks a queue message of an order update.
 *
 * @since 1.0.0
 */
class StatusChangeMessageValidator
{
    /**
     * Refuse a message without a row ID.
     *
     * @param array $data
     * @return void
     * @throws OrderSyncException
     */
    public function validate(array $data): void
    {
        if ((int)($data['id'] ?? 0) <= 0) {
            throw new OrderSyncException(__('The message has no change ID'));
        }
    }
}
