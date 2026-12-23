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

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Field\FieldOption;

/**
 * Turns an extension attribute into a field option.
 *
 * @since 1.0.0
 */
class ExtensionAttributeMapper
{
    /**
     * Map the field.
     *
     * @param string $code
     * @param string $type
     * @return FieldOption
     */
    public function map(string $code, string $type): FieldOption
    {
        $field = new FieldOption();
        $field->setCode($code);
        $field->setLabel($code);
        $field->setType($type);
        $field->setSourceType(MappingInterface::SOURCE_EXTENSION);
        $field->setIsRequired(false);

        return $field;
    }
}
