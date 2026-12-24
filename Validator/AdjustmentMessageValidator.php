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

use MageTips\Odoo\Exception\PermanentException;

/**
 * Checks a message before it is used.
 *
 * @since 1.0.0
 */
class AdjustmentMessageValidator
{
    /**
     * Check the message.
     *
     * @param array $data
     * @return void
     * @throws PermanentException
     */
    public function validate(array $data): void
    {
        if ((int)($data['id'] ?? 0) > 0) {
            return;
        }

        throw new PermanentException(__('Message has no row ID'));
    }
}
