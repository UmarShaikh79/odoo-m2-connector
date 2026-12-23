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

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\CancelOrderValidator;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: CancelOrderValidator.
 */
class CancelOrderValidatorTest extends TestCase
{
    public function testCancelledOrderIsValidWhenTheExportIsEnabled(): void
    {
        $this->assertTrue($this->validator(true)->isValid($this->order(Order::STATE_CANCELED)));
    }

    public function testMissingOpenAndDisabledAreRejected(): void
    {
        $this->assertFalse($this->validator(true)->isValid(null));
        $this->assertFalse($this->validator(true)->isValid($this->order(Order::STATE_NEW)));
        $this->assertFalse($this->validator(false)->isValid($this->order(Order::STATE_CANCELED)));
    }

    private function validator(bool $enabled): CancelOrderValidator
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        return new CancelOrderValidator($config);
    }

    private function order(string $state): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getState')->willReturn($state);

        return $order;
    }
}
