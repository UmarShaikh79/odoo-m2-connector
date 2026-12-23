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

namespace MageTips\Odoo\Test\Unit\Mapper\Customer;

use MageTips\Odoo\Data\Odoo\Address;
use MageTips\Odoo\Mapper\Customer\AddressPayloadMapper;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: AddressPayloadMapper.
 */
class AddressPayloadMapperTest extends TestCase
{
    public function testEmptyFieldsBecomeFalse(): void
    {
        $address = new Address();
        $address->setName('Ada Lovelace');
        $address->setStreet2(null);
        $address->setCountryId(57);

        $this->assertSame(
            ['name' => 'Ada Lovelace', 'street2' => false, 'country_id' => 57],
            (new AddressPayloadMapper())->map($address)
        );
    }
}
