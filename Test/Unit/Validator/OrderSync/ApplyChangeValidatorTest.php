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

namespace MageTips\Odoo\Test\Unit\Validator\OrderSync;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Config;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ApplyChangeValidator.
 */
class ApplyChangeValidatorTest extends TestCase
{
    public static function orders(): array
    {
        return [
            'comment only' => ['processing', '', true],
            'status of this state' => ['processing', 'processing', true],
            'status of another state' => ['processing', 'complete', false],
            'on hold' => ['holded', '', false],
            'closed' => ['closed', '', false],
        ];
    }

    #[DataProvider('orders')]
    public function testWhetherTheOrderMayBeUpdated(string $state, string $status, bool $allowed): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getStateStatuses')->willReturn(['processing' => 'Processing']);
        $order = $this->createStub(Order::class);
        $order->method('getState')->willReturn($state);
        $order->method('getConfig')->willReturn($config);

        $problem = (new ApplyChangeValidator())->validate($order, $status);

        $this->assertSame($allowed, $problem === null);
    }
}
