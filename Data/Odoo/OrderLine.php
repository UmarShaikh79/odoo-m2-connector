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
 * One line of an Odoo sale order. The price is without tax.
 *
 * @since 1.0.0
 */
class OrderLine extends AbstractSimpleObject
{
    private const PRODUCT_ID = 'product_id';
    private const NAME = 'name';
    private const QUANTITY = 'product_uom_qty';
    private const PRICE_UNIT = 'price_unit';
    private const TAX_IDS = 'tax_ids';
    public const EXTRA_VALUES = 'extra_values';

    /**
     * Get the Odoo product ID.
     *
     * @return int|null
     */
    public function getProductId(): ?int
    {
        return $this->_get(self::PRODUCT_ID);
    }

    /**
     * Set the Odoo product ID.
     *
     * @param int|null $productId
     * @return void
     */
    public function setProductId(?int $productId): void
    {
        $this->setData(self::PRODUCT_ID, $productId);
    }

    /**
     * Get the description.
     *
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->_get(self::NAME);
    }

    /**
     * Set the description.
     *
     * @param string|null $name
     * @return void
     */
    public function setName(?string $name): void
    {
        $this->setData(self::NAME, $name);
    }

    /**
     * Get the ordered quantity.
     *
     * @return float|null
     */
    public function getQuantity(): ?float
    {
        return $this->_get(self::QUANTITY);
    }

    /**
     * Set the ordered quantity.
     *
     * @param float|null $quantity
     * @return void
     */
    public function setQuantity(?float $quantity): void
    {
        $this->setData(self::QUANTITY, $quantity);
    }

    /**
     * Get the unit price.
     *
     * @return float|null
     */
    public function getPriceUnit(): ?float
    {
        return $this->_get(self::PRICE_UNIT);
    }

    /**
     * Set the unit price.
     *
     * @param float|null $priceUnit
     * @return void
     */
    public function setPriceUnit(?float $priceUnit): void
    {
        $this->setData(self::PRICE_UNIT, $priceUnit);
    }

    /**
     * Get the Odoo tax command.
     *
     * @return array|null
     */
    public function getTaxIds(): ?array
    {
        return $this->_get(self::TAX_IDS);
    }

    /**
     * Set the Odoo tax command.
     *
     * @param array|null $taxIds
     * @return void
     */
    public function setTaxIds(?array $taxIds): void
    {
        $this->setData(self::TAX_IDS, $taxIds);
    }

    /**
     * Get the values added by the order line mappings.
     *
     * @return array|null
     */
    public function getExtraValues(): ?array
    {
        return $this->_get(self::EXTRA_VALUES);
    }

    /**
     * Set the values added by the order line mappings.
     *
     * @param array|null $extraValues
     * @return void
     */
    public function setExtraValues(?array $extraValues): void
    {
        $this->setData(self::EXTRA_VALUES, $extraValues);
    }
}
