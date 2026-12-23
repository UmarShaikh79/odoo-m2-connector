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
 * Odoo partner IDs of one order.
 *
 * @since 1.0.0
 */
class CustomerIds extends AbstractSimpleObject
{
    private const PARTNER_ID = 'partner_id';
    private const INVOICE_ID = 'partner_invoice_id';
    private const SHIPPING_ID = 'partner_shipping_id';

    /**
     * Get the customer.
     *
     * @return int|null
     */
    public function getPartnerId(): ?int
    {
        return $this->_get(self::PARTNER_ID);
    }

    /**
     * Set the customer.
     *
     * @param int|null $partnerId
     * @return void
     */
    public function setPartnerId(?int $partnerId): void
    {
        $this->setData(self::PARTNER_ID, $partnerId);
    }

    /**
     * Get the invoice contact.
     *
     * @return int|null
     */
    public function getInvoiceId(): ?int
    {
        return $this->_get(self::INVOICE_ID);
    }

    /**
     * Set the invoice contact.
     *
     * @param int|null $invoiceId
     * @return void
     */
    public function setInvoiceId(?int $invoiceId): void
    {
        $this->setData(self::INVOICE_ID, $invoiceId);
    }

    /**
     * Get the delivery contact.
     *
     * @return int|null
     */
    public function getShippingId(): ?int
    {
        return $this->_get(self::SHIPPING_ID);
    }

    /**
     * Set the delivery contact.
     *
     * @param int|null $shippingId
     * @return void
     */
    public function setShippingId(?int $shippingId): void
    {
        $this->setData(self::SHIPPING_ID, $shippingId);
    }
}
