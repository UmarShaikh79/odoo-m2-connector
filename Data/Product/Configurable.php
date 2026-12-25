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
 * A configurable product with its children.
 *
 * @since 1.0.0
 */
class Configurable extends AbstractSimpleObject
{
    private const ATTRIBUTE_LABELS = 'attribute_labels';
    private const VARIANTS = 'variants';

    /**
     * Get the labels of the configurable attributes.
     *
     * @return string[]|null
     */
    public function getAttributeLabels(): ?array
    {
        return $this->_get(self::ATTRIBUTE_LABELS);
    }

    /**
     * Set the labels of the configurable attributes.
     *
     * @param string[]|null $attributeLabels
     * @return void
     */
    public function setAttributeLabels(?array $attributeLabels): void
    {
        $this->setData(self::ATTRIBUTE_LABELS, $attributeLabels);
    }

    /**
     * Get the children that have a value for every attribute.
     *
     * @return Variant[]|null
     */
    public function getVariants(): ?array
    {
        return $this->_get(self::VARIANTS);
    }

    /**
     * Set the children that have a value for every attribute.
     *
     * @param Variant[]|null $variants
     * @return void
     */
    public function setVariants(?array $variants): void
    {
        $this->setData(self::VARIANTS, $variants);
    }
}
