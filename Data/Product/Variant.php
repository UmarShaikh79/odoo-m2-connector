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

use Magento\Catalog\Model\Product;
use Magento\Framework\Api\AbstractSimpleObject;

/**
 * One child of a configurable product.
 *
 * @since 1.0.0
 */
class Variant extends AbstractSimpleObject
{
    private const PRODUCT = 'product';
    private const OPTIONS = 'options';

    /**
     * Get the child product.
     *
     * @return Product|null
     */
    public function getProduct(): ?Product
    {
        return $this->_get(self::PRODUCT);
    }

    /**
     * Set the child product.
     *
     * @param Product|null $product
     * @return void
     */
    public function setProduct(?Product $product): void
    {
        $this->setData(self::PRODUCT, $product);
    }

    /**
     * Get the chosen option labels, by attribute label.
     *
     * @return string[]|null
     */
    public function getOptions(): ?array
    {
        return $this->_get(self::OPTIONS);
    }

    /**
     * Set the chosen option labels, by attribute label.
     *
     * @param string[]|null $options
     * @return void
     */
    public function setOptions(?array $options): void
    {
        $this->setData(self::OPTIONS, $options);
    }
}
