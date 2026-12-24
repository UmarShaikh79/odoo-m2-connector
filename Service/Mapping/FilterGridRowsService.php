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

namespace MageTips\Odoo\Service\Mapping;

use Magento\Framework\Api\Filter;

/**
 * Filters and sorts grid rows. The rows are merged in PHP, so the database cannot do it.
 *
 * @since 1.0.0
 */
class FilterGridRowsService
{
    /**
     * Keep the rows that match every filter.
     *
     * @param array[] $rows
     * @param Filter[] $filters
     * @return array[]
     */
    public function filter(array $rows, array $filters): array
    {
        foreach ($filters as $filter) {
            $rows = array_values(array_filter($rows, function (array $row) use ($filter): bool {
                return $this->matches($row, $filter);
            }));
        }

        return $rows;
    }

    /**
     * Sort by one column.
     *
     * @param array[] $rows
     * @param string $field
     * @param string $direction
     * @return array[]
     */
    public function sort(array $rows, string $field, string $direction): array
    {
        $factor = strtoupper($direction) === 'DESC' ? -1 : 1;
        usort($rows, function (array $first, array $second) use ($field, $factor): int {
            return $factor * strnatcasecmp((string)($first[$field] ?? ''), (string)($second[$field] ?? ''));
        });

        return $rows;
    }

    /**
     * Text boxes search inside the value, dropdowns compare the whole value.
     *
     * @param array $row
     * @param Filter $filter
     * @return bool
     */
    private function matches(array $row, Filter $filter): bool
    {
        $value = (string)($row[$filter->getField()] ?? '');
        if ($filter->getConditionType() !== 'like') {
            return $value === (string)$filter->getValue();
        }

        // The grid sends "%text%" with its own wildcards escaped.
        $needle = substr((string)$filter->getValue(), 1, -1);
        $needle = strtr($needle, ['\\%' => '%', '\\_' => '_', '\\\\' => '\\']);

        if ($needle === '') {
            return true;
        }

        return stripos($value, $needle) !== false;
    }
}
