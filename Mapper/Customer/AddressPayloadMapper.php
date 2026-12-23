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

namespace MageTips\Odoo\Mapper\Customer;

use MageTips\Odoo\Data\Odoo\Address;

/**
 * Turns an address into partner values. Odoo uses false for an empty field.
 *
 * @since 1.0.0
 */
class AddressPayloadMapper
{
    /**
     * Map the address.
     *
     * @param Address $address
     * @return array
     */
    public function map(Address $address): array
    {
        $values = $address->__toArray();
        $payload = [];
        foreach ($values as $field => $value) {
            $payload[$field] = $value ?? false;
        }

        return $payload;
    }
}
