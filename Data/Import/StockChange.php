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
 * A stock quantity reported by Odoo.
 *
 * @since 1.0.0
 */
class StockChange extends AbstractSimpleObject
{
    private const SKU = 'sku';
    private const QUANTITY = 'qty';
    private const WRITE_DATE = 'write_date';

    /**
     * Get the SKU.
     *
     * @return string|null
     */
    public function getSku(): ?string
    {
        return $this->_get(self::SKU);
    }

    /**
     * Set the SKU.
     *
     * @param string|null $sku
     * @return void
     */
    public function setSku(?string $sku): void
    {
        $this->setData(self::SKU, $sku);
    }

    /**
     * Get the quantity on hand.
     *
     * @return float|null
     */
    public function getQuantity(): ?float
    {
        return $this->_get(self::QUANTITY);
    }

    /**
     * Set the quantity on hand.
     *
     * @param float|null $quantity
     * @return void
     */
    public function setQuantity(?float $quantity): void
    {
        $this->setData(self::QUANTITY, $quantity);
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
}
