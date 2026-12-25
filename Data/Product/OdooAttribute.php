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

namespace MageTips\Odoo\Data\Product;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * An Odoo attribute with the values the variants need.
 *
 * @since 1.0.0
 */
class OdooAttribute extends AbstractSimpleObject
{
    private const ATTRIBUTE_ID = 'attribute_id';
    private const VALUE_IDS = 'value_ids';

    /**
     * Get the product.attribute ID.
     *
     * @return int|null
     */
    public function getAttributeId(): ?int
    {
        return $this->_get(self::ATTRIBUTE_ID);
    }

    /**
     * Set the product.attribute ID.
     *
     * @param int|null $attributeId
     * @return void
     */
    public function setAttributeId(?int $attributeId): void
    {
        $this->setData(self::ATTRIBUTE_ID, $attributeId);
    }

    /**
     * Get the product.attribute.value IDs, by option label.
     *
     * @return int[]|null
     */
    public function getValueIds(): ?array
    {
        return $this->_get(self::VALUE_IDS);
    }

    /**
     * Set the product.attribute.value IDs, by option label.
     *
     * @param int[]|null $valueIds
     * @return void
     */
    public function setValueIds(?array $valueIds): void
    {
        $this->setData(self::VALUE_IDS, $valueIds);
    }
}
