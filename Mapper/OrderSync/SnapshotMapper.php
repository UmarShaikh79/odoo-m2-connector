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

namespace MageTips\Odoo\Mapper\OrderSync;

use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;

/**
 * Builds the state of a sale order from Odoo records.
 *
 * @since 1.0.0
 */
class SnapshotMapper
{
    /** "in_payment" is paid but not yet matched with the bank statement. */
    private const PAID_STATES = ['paid', 'in_payment'];

    /**
     * Map a sale order with its invoices and credit notes.
     *
     * @param array $sale
     * @param array $moves Records of account.move
     * @return OdooOrderSnapshot
     */
    public function map(array $sale, array $moves): OdooOrderSnapshot
    {
        $invoices = $this->getPosted($moves, 'out_invoice');

        $snapshot = new OdooOrderSnapshot();
        $snapshot->setOdooOrderId((int)$sale['id']);
        $snapshot->setState((string)$sale['state']);
        $snapshot->setDeliveryStatus((string)($sale['delivery_status'] ?? ''));
        $snapshot->setTotal((float)$sale['amount_total']);
        $snapshot->setInvoicedTotal($this->sum($invoices));
        $snapshot->setCreditTotal($this->sum($this->getPosted($moves, 'out_refund')));
        $snapshot->setPaymentState($this->getPaymentState($invoices));

        return $snapshot;
    }

    /**
     * Get the posted records of one type.
     *
     * @param array $moves
     * @param string $type
     * @return array
     */
    private function getPosted(array $moves, string $type): array
    {
        return array_values(array_filter(
            $moves,
            static fn (array $move): bool => $move['state'] === 'posted' && $move['move_type'] === $type
        ));
    }

    /**
     * Add up the totals.
     *
     * @param array $moves
     * @return float
     */
    private function sum(array $moves): float
    {
        return (float)array_sum(array_column($moves, 'amount_total'));
    }

    /**
     * Summarise how far the invoices are paid.
     *
     * @param array $invoices
     * @return string "paid", "partial" or empty
     */
    private function getPaymentState(array $invoices): string
    {
        if (empty($invoices)) {
            return '';
        }

        $states = array_column($invoices, 'payment_state');
        if (empty(array_diff($states, self::PAID_STATES))) {
            return 'paid';
        }

        if (array_intersect($states, array_merge(self::PAID_STATES, ['partial']))) {
            return 'partial';
        }

        return '';
    }
}
