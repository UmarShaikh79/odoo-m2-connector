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

namespace MageTips\Odoo\Mapper\Alert;

use MageTips\Odoo\Data\Alert\DeadRow;
use MageTips\Odoo\Data\Alert\Digest;

/**
 * Builds the content of one alert.
 *
 * @since 1.0.0
 */
class DigestMapper
{
    /**
     * Map the values.
     *
     * @param DeadRow[] $rows
     * @param int $total
     * @return Digest
     */
    public function map(array $rows, int $total): Digest
    {
        $digest = new Digest();
        $digest->setRows($rows);
        $digest->setTotal($total);

        return $digest;
    }
}
