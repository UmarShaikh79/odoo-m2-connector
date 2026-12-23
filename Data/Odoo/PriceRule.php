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
 * One price of a product in one Odoo pricelist.
 *
 * @since 1.0.0
 */
class PriceRule extends AbstractSimpleObject
{
    private const PRICELIST = 'pricelist';
    private const CURRENCY = 'currency_code';
    private const PRICE = 'price';
    private const MIN_QUANTITY = 'min_quantity';
    private const DATE_START = 'date_start';
    private const DATE_END = 'date_end';

    /**
     * Get the pricelist name.
     *
     * @return string|null
     */
    public function getPricelist(): ?string
    {
        return $this->_get(self::PRICELIST);
    }

    /**
     * Set the pricelist name.
     *
     * @param string|null $pricelist
     * @return void
     */
    public function setPricelist(?string $pricelist): void
    {
        $this->setData(self::PRICELIST, $pricelist);
    }

    /**
     * Get the currency of the pricelist.
     *
     * @return string|null
     */
    public function getCurrencyCode(): ?string
    {
        return $this->_get(self::CURRENCY);
    }

    /**
     * Set the currency of the pricelist.
     *
     * @param string|null $currencyCode
     * @return void
     */
    public function setCurrencyCode(?string $currencyCode): void
    {
        $this->setData(self::CURRENCY, $currencyCode);
    }

    /**
     * Get the price without tax.
     *
     * @return float|null
     */
    public function getPrice(): ?float
    {
        return $this->_get(self::PRICE);
    }

    /**
     * Set the price without tax.
     *
     * @param float|null $price
     * @return void
     */
    public function setPrice(?float $price): void
    {
        $this->setData(self::PRICE, $price);
    }

    /**
     * Get the quantity the price starts at.
     *
     * @return float|null
     */
    public function getMinQuantity(): ?float
    {
        return $this->_get(self::MIN_QUANTITY);
    }

    /**
     * Set the quantity the price starts at.
     *
     * @param float|null $minQuantity
     * @return void
     */
    public function setMinQuantity(?float $minQuantity): void
    {
        $this->setData(self::MIN_QUANTITY, $minQuantity);
    }

    /**
     * Get the first moment in UTC.
     *
     * @return string|null
     */
    public function getDateStart(): ?string
    {
        return $this->_get(self::DATE_START);
    }

    /**
     * Set the first moment in UTC.
     *
     * @param string|null $dateStart
     * @return void
     */
    public function setDateStart(?string $dateStart): void
    {
        $this->setData(self::DATE_START, $dateStart);
    }

    /**
     * Get the last moment in UTC.
     *
     * @return string|null
     */
    public function getDateEnd(): ?string
    {
        return $this->_get(self::DATE_END);
    }

    /**
     * Set the last moment in UTC.
     *
     * @param string|null $dateEnd
     * @return void
     */
    public function setDateEnd(?string $dateEnd): void
    {
        $this->setData(self::DATE_END, $dateEnd);
    }
}
