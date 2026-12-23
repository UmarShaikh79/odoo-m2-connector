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

namespace MageTips\Odoo\Data\Mapping;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * What an export of one order would send.
 *
 * @since 1.0.0
 */
class PayloadPreview extends AbstractSimpleObject
{
    private const STORE_ID = 'store_id';
    private const SALE_ORDER = 'sale_order';
    private const NEW_CUSTOMER = 'new_customer';
    private const EXISTING_CUSTOMER = 'existing_customer';
    private const BILLING = 'billing_address';
    private const SHIPPING = 'shipping_address';
    private const PAYMENT = 'payment';

    /**
     * Get the store of the order.
     *
     * @return int|null
     */
    public function getStoreId(): ?int
    {
        return $this->_get(self::STORE_ID);
    }

    /**
     * Set the store of the order.
     *
     * @param int $storeId
     * @return void
     */
    public function setStoreId(int $storeId): void
    {
        $this->setData(self::STORE_ID, $storeId);
    }

    /**
     * Get the sale.order values.
     *
     * @return array|null
     */
    public function getSaleOrder(): ?array
    {
        return $this->_get(self::SALE_ORDER);
    }

    /**
     * Set the sale.order values.
     *
     * @param array $saleOrder
     * @return void
     */
    public function setSaleOrder(array $saleOrder): void
    {
        $this->setData(self::SALE_ORDER, $saleOrder);
    }

    /**
     * Get the values of a new customer.
     *
     * @return array|null
     */
    public function getNewCustomer(): ?array
    {
        return $this->_get(self::NEW_CUSTOMER);
    }

    /**
     * Set the values of a new customer.
     *
     * @param array $newCustomer
     * @return void
     */
    public function setNewCustomer(array $newCustomer): void
    {
        $this->setData(self::NEW_CUSTOMER, $newCustomer);
    }

    /**
     * Get the values written to a known customer.
     *
     * @return array|null
     */
    public function getExistingCustomer(): ?array
    {
        return $this->_get(self::EXISTING_CUSTOMER);
    }

    /**
     * Set the values written to a known customer.
     *
     * @param array $existingCustomer
     * @return void
     */
    public function setExistingCustomer(array $existingCustomer): void
    {
        $this->setData(self::EXISTING_CUSTOMER, $existingCustomer);
    }

    /**
     * Get the values added to a new billing address contact.
     *
     * @return array|null
     */
    public function getBillingAddress(): ?array
    {
        return $this->_get(self::BILLING);
    }

    /**
     * Set the values added to a new billing address contact.
     *
     * @param array $billingAddress
     * @return void
     */
    public function setBillingAddress(array $billingAddress): void
    {
        $this->setData(self::BILLING, $billingAddress);
    }

    /**
     * Get the values added to a new delivery address contact.
     *
     * @return array|null
     */
    public function getShippingAddress(): ?array
    {
        return $this->_get(self::SHIPPING);
    }

    /**
     * Set the values added to a new delivery address contact.
     *
     * @param array $shippingAddress
     * @return void
     */
    public function setShippingAddress(array $shippingAddress): void
    {
        $this->setData(self::SHIPPING, $shippingAddress);
    }

    /**
     * Get the payment that would be created.
     *
     * @return array|null
     */
    public function getPayment(): ?array
    {
        return $this->_get(self::PAYMENT);
    }

    /**
     * Set the payment that would be created.
     *
     * @param array $payment
     * @return void
     */
    public function setPayment(array $payment): void
    {
        $this->setData(self::PAYMENT, $payment);
    }
}
