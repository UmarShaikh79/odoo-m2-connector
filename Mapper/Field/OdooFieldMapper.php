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
 * Turns an Odoo field definition into a field option.
 *
 * @since 1.0.0
 */
class OdooFieldMapper
{
    /**
     * Map the field.
     *
     * @param string $code
     * @param array $definition Answer of "fields_get"
     * @return FieldOption
     */
    public function map(string $code, array $definition): FieldOption
    {
        $field = new FieldOption();
        $field->setCode($code);
        $field->setLabel((string)($definition['string'] ?? $code));
        $field->setType((string)($definition['type'] ?? ''));
        $field->setIsRequired(!empty($definition['required']));

        return $field;
    }
}
