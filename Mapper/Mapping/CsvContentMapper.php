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

/**
 * Writes the header and lines of a mapping CSV.
 *
 * @since 1.0.0
 */
class CsvContentMapper
{
    /**
     * Build the file content.
     *
     * @param array[] $lines Cells of each mapping, in the column order
     * @return string
     */
    public function map(array $lines): string
    {
        $content = $this->toLine(CsvRowMapper::COLUMNS);
        foreach ($lines as $line) {
            $content .= $this->toLine($line);
        }

        return $content;
    }

    /**
     * Quote the cells of one line.
     *
     * @param string[] $cells
     * @return string
     */
    private function toLine(array $cells): string
    {
        $quoted = [];
        foreach ($cells as $cell) {
            $quoted[] = '"' . str_replace('"', '""', $cell) . '"';
        }

        return implode(',', $quoted) . "\n";
    }
}
