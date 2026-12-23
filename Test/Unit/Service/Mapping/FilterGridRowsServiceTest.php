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

namespace MageTips\Odoo\Test\Unit\Service\Mapping;

use Magento\Framework\Api\Filter;
use MageTips\Odoo\Service\Mapping\FilterGridRowsService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: FilterGridRowsService.
 *
 * @since 1.0.0
 */
class FilterGridRowsServiceTest extends TestCase
{
    private const ROWS = [
        ['odoo_field' => 'x_note', 'is_active' => 1],
        ['odoo_field' => 'partner_id', 'is_active' => 0],
    ];

    public function testTextSearchTakesWildcardsLiterally(): void
    {
        $filter = new Filter(['field' => 'odoo_field', 'value' => '%X\_N%', 'condition_type' => 'like']);

        $this->assertSame([self::ROWS[0]], (new FilterGridRowsService())->filter(self::ROWS, [$filter]));
    }

    public function testDropdownComparesTheWholeValue(): void
    {
        $filter = new Filter(['field' => 'is_active', 'value' => '0', 'condition_type' => 'eq']);

        $this->assertSame([self::ROWS[1]], (new FilterGridRowsService())->filter(self::ROWS, [$filter]));
    }

    public function testSort(): void
    {
        $rows = (new FilterGridRowsService())->sort(self::ROWS, 'odoo_field', 'asc');

        $this->assertSame(['partner_id', 'x_note'], array_column($rows, 'odoo_field'));
    }
}
