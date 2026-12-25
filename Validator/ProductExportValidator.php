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

namespace MageTips\Odoo\Validator;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use MageTips\Odoo\System\Config;

/**
 * Decides whether a product is sent to Odoo.
 *
 * @since 1.0.0
 */
class ProductExportValidator
{
    public const TYPES = [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL];

    /** @var Config */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(
        Config $config
    ) {
        $this->config = $config;
    }

    /**
     * Can this product be exported?
     *
     * @param ProductInterface $product
     * @return bool
     */
    public function isExportable(ProductInterface $product): bool
    {
        if (!$this->config->isEnabled()) {
            return false;
        }

        if (!$this->config->isProductExportEnabled()) {
            return false;
        }

        if (!in_array($product->getTypeId(), $this->getTypes(), true)) {
            return false;
        }

        return (string)$product->getSku() !== '';
    }

    /**
     * Get the product types that are sent.
     *
     * @return string[]
     */
    public function getTypes(): array
    {
        if (!$this->config->isConfigurableExportEnabled()) {
            return self::TYPES;
        }

        return array_merge(self::TYPES, [Configurable::TYPE_CODE]);
    }
}
