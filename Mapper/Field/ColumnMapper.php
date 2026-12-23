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

use MageTips\Odoo\Data\Field\FieldOption;

/**
 * Turns a column of an order table into a field option.
 *
 * @since 1.0.0
 */
class ColumnMapper
{
    /**
     * Map the field.
     *
     * @param string $column
     * @param string $type
     * @param string $sourceType
     * @return FieldOption
     */
    public function map(string $column, string $type, string $sourceType): FieldOption
    {
        $field = new FieldOption();
        $field->setCode($column);
        $field->setLabel($column);
        $field->setType($type);
        $field->setSourceType($sourceType);
        $field->setIsRequired(false);

        return $field;
    }
}
