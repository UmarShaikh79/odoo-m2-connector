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

namespace MageTips\Odoo\Test\Unit\Mapper\OrderSync;

use MageTips\Odoo\Mapper\OrderSync\SnapshotMapper;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: SnapshotMapper.
 */
class SnapshotMapperTest extends TestCase
{
    public function testOnlyPostedInvoicesAndCreditNotesCount(): void
    {
        $snapshot = (new SnapshotMapper())->map(
            ['id' => 5, 'state' => 'sale', 'amount_total' => 100.0, 'delivery_status' => false],
            [
                $this->move('out_invoice', 'posted', 'paid', 60.0),
                $this->move('out_invoice', 'posted', 'not_paid', 40.0),
                $this->move('out_invoice', 'draft', 'not_paid', 100.0),
                $this->move('out_refund', 'posted', 'paid', 15.0),
            ]
        );

        $this->assertSame(100.0, $snapshot->getInvoicedTotal());
        $this->assertSame(15.0, $snapshot->getCreditTotal());
        $this->assertSame('partial', $snapshot->getPaymentState());
        $this->assertSame('', $snapshot->getDeliveryStatus());
    }

    public function testPaymentNotYetOnTheBankStatementCountsAsPaid(): void
    {
        $snapshot = (new SnapshotMapper())->map(
            ['id' => 5, 'state' => 'sale', 'amount_total' => 10.0],
            [$this->move('out_invoice', 'posted', 'in_payment', 10.0)]
        );

        $this->assertSame('paid', $snapshot->getPaymentState());
    }

    private function move(string $type, string $state, string $payment, float $total): array
    {
        return ['move_type' => $type, 'state' => $state, 'payment_state' => $payment, 'amount_total' => $total];
    }
}
