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

namespace MageTips\Odoo\Data\Mapping;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * What a CSV import did, or would do.
 *
 * @since 1.0.0
 */
class ImportResult extends AbstractSimpleObject
{
    private const CREATED = 'created';
    private const UPDATED = 'updated';
    private const ERRORS = 'errors';

    /**
     * Get the number of new mappings.
     *
     * @return int|null
     */
    public function getCreated(): ?int
    {
        return $this->_get(self::CREATED);
    }

    /**
     * Set the number of new mappings.
     *
     * @param int $created
     * @return void
     */
    public function setCreated(int $created): void
    {
        $this->setData(self::CREATED, $created);
    }

    /**
     * Get the number of changed mappings.
     *
     * @return int|null
     */
    public function getUpdated(): ?int
    {
        return $this->_get(self::UPDATED);
    }

    /**
     * Set the number of changed mappings.
     *
     * @param int $updated
     * @return void
     */
    public function setUpdated(int $updated): void
    {
        $this->setData(self::UPDATED, $updated);
    }

    /**
     * Get the problems found.
     *
     * @return array|null
     */
    public function getErrors(): ?array
    {
        return $this->_get(self::ERRORS);
    }

    /**
     * Set the problems found.
     *
     * @param array $errors
     * @return void
     */
    public function setErrors(array $errors): void
    {
        $this->setData(self::ERRORS, $errors);
    }
}
