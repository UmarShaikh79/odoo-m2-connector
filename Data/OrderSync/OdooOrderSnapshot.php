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

namespace MageTips\Odoo\Data\OrderSync;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * The state of one sale order in Odoo.
 *
 * @since 1.0.0
 */
class OdooOrderSnapshot extends AbstractSimpleObject
{
    private const ODOOORDERID = 'odooOrderId';
    private const STATE = 'state';
    private const DELIVERYSTATUS = 'deliveryStatus';
    private const TOTAL = 'total';
    private const INVOICEDTOTAL = 'invoicedTotal';
    private const CREDITTOTAL = 'creditTotal';
    private const PAYMENTSTATE = 'paymentState';

    /**
     * Get the sale order ID.
     *
     * @return int|null
     */
    public function getOdooOrderId(): ?int
    {
        return $this->_get(self::ODOOORDERID);
    }

    /**
     * Set the sale order ID.
     *
     * @param int|null $odooOrderId
     * @return void
     */
    public function setOdooOrderId(?int $odooOrderId): void
    {
        $this->setData(self::ODOOORDERID, $odooOrderId);
    }

    /**
     * Get the sale order state.
     *
     * @return string|null
     */
    public function getState(): ?string
    {
        return $this->_get(self::STATE);
    }

    /**
     * Set the sale order state.
     *
     * @param string|null $state
     * @return void
     */
    public function setState(?string $state): void
    {
        $this->setData(self::STATE, $state);
    }

    /**
     * Get the delivery status.
     *
     * @return string|null
     */
    public function getDeliveryStatus(): ?string
    {
        return $this->_get(self::DELIVERYSTATUS);
    }

    /**
     * Set the delivery status.
     *
     * @param string|null $deliveryStatus
     * @return void
     */
    public function setDeliveryStatus(?string $deliveryStatus): void
    {
        $this->setData(self::DELIVERYSTATUS, $deliveryStatus);
    }

    /**
     * Get the sale order total.
     *
     * @return float|null
     */
    public function getTotal(): ?float
    {
        return $this->_get(self::TOTAL);
    }

    /**
     * Set the sale order total.
     *
     * @param float|null $total
     * @return void
     */
    public function setTotal(?float $total): void
    {
        $this->setData(self::TOTAL, $total);
    }

    /**
     * Get the total of posted invoices.
     *
     * @return float|null
     */
    public function getInvoicedTotal(): ?float
    {
        return $this->_get(self::INVOICEDTOTAL);
    }

    /**
     * Set the total of posted invoices.
     *
     * @param float|null $invoicedTotal
     * @return void
     */
    public function setInvoicedTotal(?float $invoicedTotal): void
    {
        $this->setData(self::INVOICEDTOTAL, $invoicedTotal);
    }

    /**
     * Get the total of posted credit notes.
     *
     * @return float|null
     */
    public function getCreditTotal(): ?float
    {
        return $this->_get(self::CREDITTOTAL);
    }

    /**
     * Set the total of posted credit notes.
     *
     * @param float|null $creditTotal
     * @return void
     */
    public function setCreditTotal(?float $creditTotal): void
    {
        $this->setData(self::CREDITTOTAL, $creditTotal);
    }

    /**
     * Get paid, partial or empty.
     *
     * @return string|null
     */
    public function getPaymentState(): ?string
    {
        return $this->_get(self::PAYMENTSTATE);
    }

    /**
     * Set paid, partial or empty.
     *
     * @param string|null $paymentState
     * @return void
     */
    public function setPaymentState(?string $paymentState): void
    {
        $this->setData(self::PAYMENTSTATE, $paymentState);
    }
}
