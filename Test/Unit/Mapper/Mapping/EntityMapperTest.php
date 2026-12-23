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

namespace MageTips\Odoo\Test\Unit\Mapper\Mapping;

use MageTips\Odoo\Mapper\Mapping\EntityMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: EntityMapper.
 */
class EntityMapperTest extends TestCase
{
    #[DataProvider('requests')]
    public function testRequestIsTurnedIntoAnEntity(string $requested, string $expected): void
    {
        $this->assertSame($expected, (new EntityMapper())->map($requested));
    }

    public static function requests(): array
    {
        return [
            ['order_line', 'order_line'],
            ['billingaddress', 'billing_address'],
            ['customer', 'customer'],
            ['nonsense', 'order'],
            ['', 'order'],
        ];
    }
}
