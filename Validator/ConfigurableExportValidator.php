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

use MageTips\Odoo\Data\Product\OdooAttribute;
use MageTips\Odoo\Exception\ProductException;

/**
 * Checks that the attributes of an Odoo product still fit the configurable product.
 *
 * @since 1.0.0
 */
class ConfigurableExportValidator
{
    /**
     * Adding or removing an attribute would make Odoo archive the existing variants, so a person decides.
     *
     * @param array $lines Attribute lines of the Odoo product
     * @param OdooAttribute[] $attributes
     * @param string $sku
     * @return void
     * @throws ProductException
     */
    public function assertSameAttributes(array $lines, array $attributes, string $sku): void
    {
        $inOdoo = array_map(static fn (array $line) => (int)$line['attribute_id'][0], $lines);
        $inMagento = array_map(static fn (OdooAttribute $attribute) => $attribute->getAttributeId(), $attributes);
        sort($inOdoo);
        $inMagento = array_values($inMagento);
        sort($inMagento);
        if ($inOdoo !== $inMagento) {
            throw new ProductException(__('The attributes of %1 differ in Odoo. Change them there first.', $sku));
        }
    }
}
