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

use MageTips\Odoo\Exception\InventoryException;

/**
 * Checks a stock message from the queue.
 *
 * @since 1.0.0
 */
class StockMessageValidator
{
    private const REQUIRED = ['sku', 'qty', 'write_date'];

    /**
     * Validate a decoded queue message.
     *
     * @param array $data
     * @return void
     * @throws InventoryException
     */
    public function validate(array $data): void
    {
        foreach (self::REQUIRED as $key) {
            if (isset($data[$key])) {
                continue;
            }

            throw new InventoryException(__('Queue message has no %1', $key));
        }
    }
}
