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

namespace MageTips\Odoo\Mapper\Mapping;

use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * One CSV line per mapping, using the same values as the admin form.
 *
 * @since 1.0.0
 */
class CsvRowMapper
{
    public const COLUMNS = [
        'odoo_field',
        'source_type',
        'magento_field',
        'conversion',
        'value_map',
        'default_value',
        'is_required',
        'send_on',
        'is_active',
    ];

    /** @var \MageTips\Odoo\Mapper\Mapping\ValueMapMapper */
    private $valueMapMapper;

    /**
     * @param ValueMapMapper $valueMapMapper
     */
    public function __construct(
        ValueMapMapper $valueMapMapper
    ) {
        $this->valueMapMapper = $valueMapMapper;
    }

    /**
     * Turn a mapping into its CSV cells.
     *
     * @param MappingInterface $mapping
     * @return string[]
     */
    public function toCsv(MappingInterface $mapping): array
    {
        $cells = [
            $mapping->getOdooField(),
            $mapping->getSourceType(),
            $mapping->getMagentoField(),
            $mapping->getConversion(),
            $this->valueMapMapper->toText($mapping->getValueMap()),
            $mapping->getDefaultValue(),
            (int)$mapping->getIsRequired(),
            $mapping->getSendOn(),
            (int)$mapping->getIsActive(),
        ];

        return array_map([$this, 'protect'], $cells);
    }

    /**
     * Turn a CSV line into form values.
     *
     * @param string[] $row Column name to cell
     * @return array
     */
    public function toForm(array $row): array
    {
        $values = array_map([$this, 'unprotect'], $row);
        $values['source'] = $values['source_type'] . ':' . $values['magento_field'];

        return $values;
    }

    /**
     * Stop spreadsheets from running a cell as a formula.
     *
     * @param mixed $cell
     * @return string
     */
    private function protect($cell): string
    {
        $cell = (string)$cell;

        return preg_match('/^[=+\-@]/', $cell) ? "'" . $cell : $cell;
    }

    /**
     * Remove the protection again.
     *
     * @param string $cell
     * @return string
     */
    private function unprotect(string $cell): string
    {
        return preg_match('/^\'[=+\-@]/', $cell) ? substr($cell, 1) : $cell;
    }
}
