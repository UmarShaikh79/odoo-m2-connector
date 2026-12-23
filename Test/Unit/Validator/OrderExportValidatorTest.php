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
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Exception\OrderValidationException;
use MageTips\Odoo\Validator\OrderExportValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: OrderExportValidator.
 */
class OrderExportValidatorTest extends TestCase
{
    #[DataProvider('invalidOrders')]
    public function testInvalidOrderIsRejected(string $number, string $email, bool $hasItem, string $reason): void
    {
        $this->expectException(OrderValidationException::class);
        $this->expectExceptionMessage($reason);

        (new OrderExportValidator())->validate($this->order($number, $email, $hasItem));
    }

    public static function invalidOrders(): array
    {
        return [
            'no number' => ['', 'a@example.test', true, 'Order has no order number'],
            'no email' => ['1', '', true, 'Order has no customer email'],
            'no items' => ['1', 'a@example.test', false, 'Order has no exportable items'],
        ];
    }

    public function testCompleteOrderPasses(): void
    {
        $this->expectNotToPerformAssertions();

        (new OrderExportValidator())->validate($this->order('1', 'a@example.test', true));
    }

    private function order(string $number, string $email, bool $hasItem): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getIncrementId')->willReturn($number);
        $order->method('getCustomerEmail')->willReturn($email);
        $order->method('getItems')->willReturn($hasItem ? [$this->createStub(OrderItemInterface::class)] : []);
        return $order;
    }
}
