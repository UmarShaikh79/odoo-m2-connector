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
 * An Odoo sale order ready to be created.
 *
 * @since 1.0.0
 */
class SaleOrder extends AbstractSimpleObject
{
    private const PRICELIST_ID = 'pricelist_id';
    private const CUSTOMER = 'customer';
    private const CLIENT_ORDER_REF = 'client_order_ref';
    private const ORDER_LINE = 'order_line';

    /**
     * Get the partner IDs.
     *
     * @return CustomerIds|null
     */
    public function getCustomer(): ?CustomerIds
    {
        return $this->_get(self::CUSTOMER);
    }

    /**
     * Set the partner IDs.
     *
     * @param CustomerIds|null $customer
     * @return void
     */
    public function setCustomer(?CustomerIds $customer): void
    {
        $this->setData(self::CUSTOMER, $customer);
    }

    /**
     * Get the Magento order number.
     *
     * @return string|null
     */
    public function getClientOrderRef(): ?string
    {
        return $this->_get(self::CLIENT_ORDER_REF);
    }

    /**
     * Set the Magento order number.
     *
     * @param string|null $clientOrderRef
     * @return void
     */
    public function setClientOrderRef(?string $clientOrderRef): void
    {
        $this->setData(self::CLIENT_ORDER_REF, $clientOrderRef);
    }

    /**
     * Get the order lines.
     *
     * @return OrderLine[]|null
     */
    public function getOrderLines(): ?array
    {
        return $this->_get(self::ORDER_LINE);
    }

    /**
     * Set the order lines.
     *
     * @param OrderLine[]|null $orderLines
     * @return void
     */
    public function setOrderLines(?array $orderLines): void
    {
        $this->setData(self::ORDER_LINE, $orderLines);
    }

    /**
     * Get the pricelist, which gives the order its currency.
     *
     * @return int|null
     */
    public function getPricelistId(): ?int
    {
        return $this->_get(self::PRICELIST_ID);
    }

    /**
     * Set the pricelist.
     *
     * @param int|null $pricelistId
     * @return void
     */
    public function setPricelistId(?int $pricelistId): void
    {
        $this->setData(self::PRICELIST_ID, $pricelistId);
    }
}
