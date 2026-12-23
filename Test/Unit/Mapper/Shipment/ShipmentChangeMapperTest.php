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

namespace MageTips\Odoo\Test\Unit\Mapper\Shipment;

use MageTips\Odoo\Mapper\Shipment\ShipmentChangeMapper;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ShipmentChangeMapper.
 */
class ShipmentChangeMapperTest extends TestCase
{
    public function testQuantitiesOfTheSameSkuAreAddedUp(): void
    {
        $change = (new ShipmentChangeMapper())->map([
            'picking' => 'WH/OUT/1',
            'order_ref' => '000000001',
            'write_date' => '2026-01-01 00:00:00',
            'items' => [['sku' => 'A', 'qty' => 1], ['sku' => 'A', 'qty' => 2]],
        ]);

        $this->assertSame(['A' => 3.0], $change->getQuantities());
        $this->assertSame('000000001', $change->getOrderReference());
    }
}
