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

namespace MageTips\Odoo\Data\Import;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * The queue message of one Odoo delivery.
 *
 * @since 1.0.0
 */
class ShipmentMessage extends AbstractSimpleObject
{
    private const TRACKING = 'tracking';
    private const CARRIER = 'carrier';
    private const PICKING = 'picking';
    private const ORDER_REFERENCE = 'order_ref';
    private const WRITE_DATE = 'write_date';
    private const ITEMS = 'items';

    /**
     * Get the Odoo delivery name.
     *
     * @return string|null
     */
    public function getPicking(): ?string
    {
        return $this->_get(self::PICKING);
    }

    /**
     * Set the Odoo delivery name.
     *
     * @param string|null $picking
     * @return void
     */
    public function setPicking(?string $picking): void
    {
        $this->setData(self::PICKING, $picking);
    }

    /**
     * Get the Magento order number.
     *
     * @return string|null
     */
    public function getOrderReference(): ?string
    {
        return $this->_get(self::ORDER_REFERENCE);
    }

    /**
     * Set the Magento order number.
     *
     * @param string|null $orderReference
     * @return void
     */
    public function setOrderReference(?string $orderReference): void
    {
        $this->setData(self::ORDER_REFERENCE, $orderReference);
    }

    /**
     * Get the time of the change in Odoo.
     *
     * @return string|null
     */
    public function getWriteDate(): ?string
    {
        return $this->_get(self::WRITE_DATE);
    }

    /**
     * Set the time of the change in Odoo.
     *
     * @param string|null $writeDate
     * @return void
     */
    public function setWriteDate(?string $writeDate): void
    {
        $this->setData(self::WRITE_DATE, $writeDate);
    }

    /**
     * Get the delivered SKUs and quantities.
     *
     * @return array|null
     */
    public function getItems(): ?array
    {
        return $this->_get(self::ITEMS);
    }

    /**
     * Set the delivered SKUs and quantities.
     *
     * @param array|null $items
     * @return void
     */
    public function setItems(?array $items): void
    {
        $this->setData(self::ITEMS, $items);
    }

    /**
     * Get the tracking reference of Odoo.
     *
     * @return string|null
     */
    public function getTracking(): ?string
    {
        return $this->_get(self::TRACKING);
    }

    /**
     * Set the tracking reference of Odoo.
     *
     * @param string|null $tracking
     * @return void
     */
    public function setTracking(?string $tracking): void
    {
        $this->setData(self::TRACKING, $tracking);
    }

    /**
     * Get the carrier name.
     *
     * @return string|null
     */
    public function getCarrier(): ?string
    {
        return $this->_get(self::CARRIER);
    }

    /**
     * Set the carrier name.
     *
     * @param string|null $carrier
     * @return void
     */
    public function setCarrier(?string $carrier): void
    {
        $this->setData(self::CARRIER, $carrier);
    }
}
