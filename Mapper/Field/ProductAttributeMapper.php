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

namespace MageTips\Odoo\Mapper\Field;

use Magento\Catalog\Api\Data\ProductAttributeInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Field\FieldOption;

/**
 * Turns a product attribute into a field option.
 *
 * @since 1.0.0
 */
class ProductAttributeMapper
{
    /**
     * Map the field.
     *
     * @param ProductAttributeInterface $attribute
     * @return FieldOption
     */
    public function map(ProductAttributeInterface $attribute): FieldOption
    {
        $code = (string)$attribute->getAttributeCode();
        $label = (string)$attribute->getDefaultFrontendLabel() ?: $code;

        $field = new FieldOption();
        $field->setCode($code);
        $field->setLabel($label);
        $field->setType((string)$attribute->getFrontendInput());
        $field->setSourceType(MappingInterface::SOURCE_PRODUCT);
        $field->setIsRequired(false);

        return $field;
    }
}
