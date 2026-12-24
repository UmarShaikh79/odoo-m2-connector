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

namespace MageTips\Odoo\Test\Unit\Service\Export\Order;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderPaymentInterface;
use MageTips\Odoo\Exception\OrderExportException;
use MageTips\Odoo\Service\Export\Order\ConfirmOrderService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ConfirmOrderService.
 */
class ConfirmOrderServiceTest extends TestCase
{
    /** @var string[] Odoo calls, in order */
    private array $calls = [];

    public function testChosenMethodIsConfirmed(): void
    {
        $this->confirm(['checkmo'], ['draft', 'sale']);

        $this->assertSame(['read', 'action_confirm', 'read'], $this->calls);
    }

    public function testNothingIsSentWhenTheMethodIsNotChosen(): void
    {
        $this->confirm([], ['draft']);

        $this->assertSame([], $this->calls);
    }

    public function testConfirmedOrCancelledOrderIsLeftAlone(): void
    {
        $this->confirm(['checkmo'], ['cancel']);

        $this->assertSame(['read'], $this->calls);
    }

    public function testDifferentTotalStaysAQuotation(): void
    {
        $this->confirm(['checkmo'], ['draft'], 90.0);

        $this->assertSame(['read'], $this->calls);
    }

    public function testRefusedConfirmationFails(): void
    {
        $this->expectException(OrderExportException::class);

        $this->confirm(['checkmo'], ['draft', 'draft']);
    }

    private function confirm(array $methods, array $states, float $odooTotal = 100.0): void
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            function (string $model, string $method) use (&$states, $odooTotal) {
                $this->calls[] = $method;
                if ($method !== 'read') {
                    return true;
                }

                return [['state' => array_shift($states), 'amount_total' => $odooTotal]];
            }
        );
        $config = $this->createStub(Config::class);
        $config->method('getConfirmPaymentMethods')->willReturn($methods);
        $payment = $this->createStub(OrderPaymentInterface::class);
        $payment->method('getMethod')->willReturn('checkmo');
        $order = $this->createStub(OrderInterface::class);
        $order->method('getPayment')->willReturn($payment);
        $order->method('getGrandTotal')->willReturn(100.0);

        (new ConfirmOrderService($odoo, $config))->execute($order, 7);
    }
}
