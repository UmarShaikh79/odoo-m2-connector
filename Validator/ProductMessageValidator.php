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

use MageTips\Odoo\Exception\ProductException;

/**
 * Checks a product export message.
 *
 * @since 1.0.0
 */
class ProductMessageValidator
{
    /**
     * Require a product ID.
     *
     * @param array $data
     * @return void
     * @throws ProductException
     */
    public function validate(array $data): void
    {
        if ((int)($data['product_id'] ?? 0) > 0) {
            return;
        }

        throw new ProductException(__('The message has no product ID'));
    }
}
