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

namespace MageTips\Odoo\Test\Unit\Mapper\Order;

use Magento\Sales\Model\Order\Item;
use MageTips\Odoo\Mapper\Order\RemovedQuantityMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: RemovedQuantityMapper.
 */
class RemovedQuantityMapperTest extends TestCase
{
    #[DataProvider('cases')]
    public function testRemovedQuantity(array $quantities, float $delivered, float $expected): void
    {
        [$canceled, $refunded, $shipped, $isVirtual] = $quantities;
        $item = $this->createStub(Item::class);
        $item->method('getQtyOrdered')->willReturn(3.0);
        $item->method('getQtyCanceled')->willReturn($canceled);
        $item->method('getQtyRefunded')->willReturn($refunded);
        $item->method('getQtyShipped')->willReturn($shipped);
        $item->method('getIsVirtual')->willReturn($isVirtual);

        $this->assertSame($expected, (new RemovedQuantityMapper())->map($item, $delivered));
    }

    public static function cases(): array
    {
        return [
            'nothing happened' => [[0.0, 0.0, 0.0, false], 0.0, 0.0],
            'refunded before shipping' => [[0.0, 2.0, 0.0, false], 0.0, 2.0],
            'refund counts against shipped first' => [[0.0, 1.0, 1.0, false], 0.0, 0.0],
            'partly shipped, all refunded' => [[0.0, 3.0, 1.0, false], 0.0, 2.0],
            'Odoo delivered before Magento knows' => [[0.0, 2.0, 0.0, false], 2.0, 0.0],
            'cancelled and refunded' => [[2.0, 1.0, 0.0, false], 0.0, 3.0],
            'virtual item' => [[0.0, 2.0, 0.0, true], 0.0, 0.0],
        ];
    }
}
