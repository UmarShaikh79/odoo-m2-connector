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

namespace MageTips\Odoo\Data\Odoo;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * One payment of an order, before the Odoo IDs are looked up.
 *
 * @since 1.0.0
 */
class TenderLine extends AbstractSimpleObject
{
    private const AMOUNT = 'amount';
    private const CURRENCY = 'currency_code';
    private const DATE = 'date';
    private const ORDER_NUMBER = 'order_number';
    private const TRANSACTION = 'transaction_id';
    private const METHOD = 'method';

    /**
     * Get the amount in the order currency.
     *
     * @return float|null
     */
    public function getAmount(): ?float
    {
        return $this->_get(self::AMOUNT);
    }

    /**
     * Set the amount in the order currency.
     *
     * @param float|null $amount
     * @return void
     */
    public function setAmount(?float $amount): void
    {
        $this->setData(self::AMOUNT, $amount);
    }

    /**
     * Get the currency code.
     *
     * @return string|null
     */
    public function getCurrencyCode(): ?string
    {
        return $this->_get(self::CURRENCY);
    }

    /**
     * Set the currency code.
     *
     * @param string|null $currencyCode
     * @return void
     */
    public function setCurrencyCode(?string $currencyCode): void
    {
        $this->setData(self::CURRENCY, $currencyCode);
    }

    /**
     * Get the payment date as Y-m-d.
     *
     * @return string|null
     */
    public function getDate(): ?string
    {
        return $this->_get(self::DATE);
    }

    /**
     * Set the payment date as Y-m-d.
     *
     * @param string|null $date
     * @return void
     */
    public function setDate(?string $date): void
    {
        $this->setData(self::DATE, $date);
    }

    /**
     * Get the order number.
     *
     * @return string|null
     */
    public function getOrderNumber(): ?string
    {
        return $this->_get(self::ORDER_NUMBER);
    }

    /**
     * Set the order number.
     *
     * @param string|null $orderNumber
     * @return void
     */
    public function setOrderNumber(?string $orderNumber): void
    {
        $this->setData(self::ORDER_NUMBER, $orderNumber);
    }

    /**
     * Get the gateway transaction ID.
     *
     * @return string|null
     */
    public function getTransactionId(): ?string
    {
        return $this->_get(self::TRANSACTION);
    }

    /**
     * Set the gateway transaction ID.
     *
     * @param string|null $transactionId
     * @return void
     */
    public function setTransactionId(?string $transactionId): void
    {
        $this->setData(self::TRANSACTION, $transactionId);
    }

    /**
     * Get the Magento payment method code.
     *
     * @return string|null
     */
    public function getMethod(): ?string
    {
        return $this->_get(self::METHOD);
    }

    /**
     * Set the Magento payment method code.
     *
     * @param string|null $method
     * @return void
     */
    public function setMethod(?string $method): void
    {
        $this->setData(self::METHOD, $method);
    }
}
