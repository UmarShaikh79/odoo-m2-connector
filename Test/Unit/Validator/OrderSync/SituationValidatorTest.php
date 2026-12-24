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

use Magento\Payment\Model\MethodInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Mapper\OrderSync\DecisionMapper;
use MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService;
use MageTips\Odoo\System\Config\Source\SyncResult;
use MageTips\Odoo\Validator\OrderSync\CancelledValidator;
use MageTips\Odoo\Validator\OrderSync\InvoiceValidator;
use MageTips\Odoo\Validator\OrderSync\PaidValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: the checks of changes from Odoo.
 */
class SituationValidatorTest extends TestCase
{
    public static function cancellations(): array
    {
        return [
            'already cancelled' => [['getState' => 'canceled'], SyncResult::IGNORE],
            'already invoiced' => [['getTotalInvoiced' => 100.0], SyncResult::HOLD],
            'already shipped' => [['hasShipments' => true], SyncResult::HOLD],
            'not allowed' => [['canCancel' => false], SyncResult::HOLD],
            'untouched order' => [['canCancel' => true], SyncResult::APPLY],
        ];
    }

    #[DataProvider('cancellations')]
    public function testCancelledInOdoo(array $order, string $expected): void
    {
        $validator = new CancelledValidator(new DecisionMapper());

        $decision = $validator->validate($this->order($order), new OdooOrderSnapshot());

        $this->assertSame($expected, $decision->getResult());
    }

    public static function invoices(): array
    {
        return [
            'already invoiced' => [100.0, true, 100.0, SyncResult::IGNORE],
            'only part of the order' => [0.0, true, 40.0, SyncResult::HOLD],
            'card not captured' => [0.0, false, 100.0, SyncResult::HOLD],
            'small difference' => [0.0, true, 100.03, SyncResult::TOLERATE],
            'matching' => [0.0, true, 100.0, SyncResult::APPLY],
        ];
    }

    #[DataProvider('invoices')]
    public function testInvoicedInOdoo(float $invoiced, bool $offline, float $odooTotal, string $expected): void
    {
        $order = $this->order(
            ['getGrandTotal' => 100.0, 'getTotalInvoiced' => $invoiced, 'canInvoice' => true],
            $offline
        );
        $snapshot = new OdooOrderSnapshot();
        $snapshot->setInvoicedTotal($odooTotal);

        $validator = new InvoiceValidator(new DecisionMapper(), new GetExpectedTotalService());
        $decision = $validator->validate($order, $snapshot);

        $this->assertSame($expected, $decision->getResult());
    }

    public function testCancelledItemsAreNotExpectedOnTheInvoice(): void
    {
        $order = $this->order(['getGrandTotal' => 100.0, 'getTotalCanceled' => 30.0, 'canInvoice' => true]);
        $snapshot = new OdooOrderSnapshot();
        $snapshot->setInvoicedTotal(70.0);
        $validator = new InvoiceValidator(new DecisionMapper(), new GetExpectedTotalService());

        $this->assertSame(SyncResult::APPLY, $validator->validate($order, $snapshot)->getResult());
    }

    public function testPaidOnlinePaymentIsHeld(): void
    {
        $order = $this->order(['getGrandTotal' => 100.0, 'getTotalPaid' => 0.0], false);

        $validator = new PaidValidator(new DecisionMapper(), new GetExpectedTotalService());
        $decision = $validator->validate($order, new OdooOrderSnapshot());

        $this->assertSame(SyncResult::HOLD, $decision->getResult());
    }

    private function order(array $values, bool $offline = true): Order
    {
        $method = $this->createStub(MethodInterface::class);
        $method->method('isOffline')->willReturn($offline);
        $payment = $this->createStub(Payment::class);
        $payment->method('getMethodInstance')->willReturn($method);

        $order = $this->createStub(Order::class);
        $order->method('getPayment')->willReturn($payment);
        foreach ($values as $name => $value) {
            $order->method($name)->willReturn($value);
        }

        return $order;
    }
}
