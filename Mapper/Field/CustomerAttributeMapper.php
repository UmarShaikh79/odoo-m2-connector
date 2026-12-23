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

use Magento\Customer\Api\Data\AttributeMetadataInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Field\FieldOption;

/**
 * Turns a customer attribute into a field option.
 *
 * @since 1.0.0
 */
class CustomerAttributeMapper
{
    /**
     * Map the field.
     *
     * @param AttributeMetadataInterface $attribute
     * @return FieldOption
     */
    public function map(AttributeMetadataInterface $attribute): FieldOption
    {
        $code = (string)$attribute->getAttributeCode();
        $label = (string)$attribute->getFrontendLabel() ?: $code;

        $field = new FieldOption();
        $field->setCode($code);
        $field->setLabel($label);
        $field->setType((string)$attribute->getFrontendInput());
        $field->setSourceType(MappingInterface::SOURCE_ATTRIBUTE);
        $field->setIsRequired(false);

        return $field;
    }
}
