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

use MageTips\Odoo\Exception\MappingException;

/**
 * Converts the value map between the text box and storage.
 *
 * @since 1.0.0
 */
class ValueMapMapper
{
    /**
     * Turn "magento=odoo" lines into JSON.
     *
     * @param string $text
     * @return string|null
     * @throws MappingException
     */
    public function toStorage(string $text): ?string
    {
        $map = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                throw new MappingException(__('Write each value map line as magento=odoo'));
            }

            $map[trim($parts[0])] = trim($parts[1]);
        }

        return $map ? json_encode($map, JSON_UNESCAPED_UNICODE) : null;
    }

    /**
     * Turn the stored JSON back into lines.
     *
     * @param string|null $json
     * @return string
     */
    public function toText(?string $json): string
    {
        $map = json_decode((string)$json, true);
        if (!is_array($map)) {
            return '';
        }

        $lines = [];
        foreach ($map as $from => $to) {
            $lines[] = $from . '=' . $to;
        }

        return implode("\n", $lines);
    }
}
