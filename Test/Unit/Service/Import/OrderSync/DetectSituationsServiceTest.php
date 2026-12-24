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

namespace MageTips\Odoo\Test\Unit\Service\Import\OrderSync;

use Magento\Sales\Model\Order;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Service\Import\OrderSync\DetectSituationsService;
use MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: DetectSituationsService.
 */
class DetectSituationsServiceTest extends TestCase
{
    public static function totals(): array
    {
        return [
            'unchanged' => [100.0, 0.0, false],
            'lowered for a refund before shipping' => [60.0, 40.0, false],
            'refunded after shipping, Odoo keeps the total' => [100.0, 40.0, false],
            'lowered by someone in Odoo' => [60.0, 0.0, true],
            'raised in Odoo' => [120.0, 40.0, true],
        ];
    }

    #[DataProvider('totals')]
    public function testChangedTotal(float $odooTotal, float $refunded, bool $expected): void
    {
        $order = $this->createStub(Order::class);
        $order->method('getGrandTotal')->willReturn(100.0);
        $order->method('getTotalRefunded')->willReturn($refunded);
        $snapshot = new OdooOrderSnapshot();
        $snapshot->setState('sale');
        $snapshot->setTotal($odooTotal);

        $situations = (new DetectSituationsService(new GetExpectedTotalService()))->execute($order, $snapshot);

        $this->assertSame($expected, in_array('lines_changed', $situations, true));
    }
}
