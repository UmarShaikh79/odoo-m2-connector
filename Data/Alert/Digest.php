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

namespace MageTips\Odoo\Data\Alert;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * The failed exports of one alert.
 *
 * @since 1.0.0
 */
class Digest extends AbstractSimpleObject
{
    private const ROWS = 'rows';
    private const TOTAL = 'total';

    /**
     * Get the rows listed in the email.
     *
     * @return DeadRow[]|null
     */
    public function getRows(): ?array
    {
        return $this->_get(self::ROWS);
    }

    /**
     * Set the rows listed in the email.
     *
     * @param DeadRow[]|null $rows
     * @return void
     */
    public function setRows(?array $rows): void
    {
        $this->setData(self::ROWS, $rows);
    }

    /**
     * Get the number of failed exports.
     *
     * @return int|null
     */
    public function getTotal(): ?int
    {
        return $this->_get(self::TOTAL);
    }

    /**
     * Set the number of failed exports.
     *
     * @param int|null $total
     * @return void
     */
    public function setTotal(?int $total): void
    {
        $this->setData(self::TOTAL, $total);
    }
}
