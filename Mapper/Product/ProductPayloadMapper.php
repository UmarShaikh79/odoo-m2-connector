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

namespace MageTips\Odoo\Mapper\Product;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use MageTips\Odoo\System\Config;

/**
 * Turns a Magento product into the values of an Odoo product.
 *
 * @since 1.0.0
 */
class ProductPayloadMapper
{
    /** The first version that splits the product type into "type" and "is_storable". */
    private const FIRST_STORABLE_FLAG_VERSION = 18;

    /** Fields Odoo keeps on the variant itself; every other field belongs to the template and all its variants. */
    private const VARIANT_FIELDS = ['default_code', 'barcode', 'weight', 'volume', 'standard_price'];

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
     * Map the values that are written on every export.
     *
     * @param Product $product
     * @param float|null $price Without tax; null if Odoo's currency differs from the shop's
     * @return array
     */
    public function map(Product $product, ?float $price): array
    {
        $values = [
            'name' => (string)$product->getName(),
            'default_code' => (string)$product->getSku(),
            'weight' => (float)$product->getWeight(),
        ];
        if ($price !== null) {
            $values['list_price'] = $price;
        }

        return $values;
    }

    /**
     * Keep the values that change one variant only.
     *
     * @param array $values
     * @return array
     */
    public function mapVariant(array $values): array
    {
        return array_intersect_key($values, array_flip(self::VARIANT_FIELDS));
    }

    /**
     * Keep the values that belong to the template of a product with variants.
     *
     * @param array $values
     * @return array
     */
    public function mapTemplate(array $values): array
    {
        return array_diff_key($values, array_flip(self::VARIANT_FIELDS));
    }

    /**
     * Map the product type. Only for new products: Odoo does not let it change once stock has moved.
     *
     * @param Product $product
     * @return array
     */
    public function mapType(Product $product): array
    {
        return $this->mapStockType($product->getTypeId() === Type::TYPE_SIMPLE);
    }

    /**
     * Map the type fields of a stocked product or a service.
     *
     * @param bool $isStocked
     * @return array
     */
    public function mapStockType(bool $isStocked): array
    {
        if ($this->config->getOdooVersion() < self::FIRST_STORABLE_FLAG_VERSION) {
            return ['detailed_type' => $isStocked ? 'product' : 'service'];
        }

        if (!$isStocked) {
            return ['type' => 'service'];
        }

        return ['type' => 'consu', 'is_storable' => true];
    }
}
