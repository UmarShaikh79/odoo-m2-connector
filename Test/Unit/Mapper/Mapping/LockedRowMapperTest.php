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

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\LockedRowMapper;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: LockedRowMapper.
 */
class LockedRowMapperTest extends TestCase
{
    public function testCustomerListsOnlyWhatTheConnectorSends(): void
    {
        $this->assertSame(['email'], $this->fields(MappingInterface::CUSTOMER));
    }

    public function testCustomerCompanyAndTypeStayProtected(): void
    {
        $protected = MappingInterface::CORE_FIELDS[MappingInterface::CUSTOMER];

        $this->assertContains('parent_id', $protected);
        $this->assertContains('type', $protected);
    }

    public function testAddressStillListsCompanyAndType(): void
    {
        $fields = $this->fields(MappingInterface::BILLING_ADDRESS);

        $this->assertContains('parent_id', $fields);
        $this->assertContains('type', $fields);
    }

    private function fields(string $entityType): array
    {
        return array_column((new LockedRowMapper())->map($entityType), 'odoo_field');
    }
}
