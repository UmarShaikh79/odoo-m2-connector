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

namespace MageTips\Odoo\Test\Unit\Validator;

use Magento\Sales\Model\Order;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\OrderStatusChangeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: OrderStatusChangeValidator.
 */
class OrderStatusChangeValidatorTest extends TestCase
{
    #[DataProvider('cases')]
    public function testOnlyANewSelectedStatusCounts(string $status, bool $changed, array $selected, bool $valid): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $config->method('getExportStatuses')->willReturn($selected);
        $order = $this->createStub(Order::class);
        $order->method('getStatus')->willReturn($status);
        $order->method('dataHasChangedFor')->willReturn($changed);

        $this->assertSame($valid, (new OrderStatusChangeValidator($config))->isValid($order));
    }

    public static function cases(): array
    {
        return [
            'reaches a selected status' => ['processing', true, ['processing'], true],
            'saved without a status change' => ['processing', false, ['processing'], false],
            'status not selected' => ['complete', true, ['processing'], false],
            'nothing selected' => ['processing', true, [], false],
        ];
    }
}
