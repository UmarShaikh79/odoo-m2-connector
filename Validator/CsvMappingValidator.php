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

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Exception\MappingException;

/**
 * Checks a CSV line against the fields that really exist.
 *
 * @since 1.0.0
 */
class CsvMappingValidator
{
    /** @var \MageTips\Odoo\Validator\MappingValidator */
    private $mappingValidator;

    /**
     * @param MappingValidator $mappingValidator
     */
    public function __construct(
        MappingValidator $mappingValidator
    ) {
        $this->mappingValidator = $mappingValidator;
    }

    /**
     * Check the yes/no cells and that both fields exist.
     *
     * @param array $values Form values of the line
     * @param MappingInterface $mapping
     * @param string[] $odooFields
     * @param string[] $sources "type:field" of every Magento source
     * @return void
     * @throws MappingException
     */
    public function validate(array $values, MappingInterface $mapping, array $odooFields, array $sources): void
    {
        $this->assertYesNo($values, 'is_required');
        $this->assertYesNo($values, 'is_active');
        $this->mappingValidator->validate($mapping);
        if (!in_array($mapping->getOdooField(), $odooFields, true)) {
            throw new MappingException(__('Odoo has no field "%1" that can be filled', $mapping->getOdooField()));
        }

        if ($mapping->getSourceType() === MappingInterface::SOURCE_STATIC) {
            return;
        }

        if (!in_array($values['source'], $sources, true)) {
            throw new MappingException(__('Magento has no source "%1"', $values['source']));
        }
    }

    /**
     * Only 0, 1 or nothing: "no" would otherwise count as yes.
     *
     * @param array $values
     * @param string $column
     * @return void
     * @throws MappingException
     */
    private function assertYesNo(array $values, string $column): void
    {
        if (in_array($values[$column], ['', '0', '1'], true)) {
            return;
        }

        throw new MappingException(__('%1 must be 0 or 1', $column));
    }
}
