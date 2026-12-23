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

namespace MageTips\Odoo\Data\PayloadView;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * A payload split into single values and tables.
 *
 * @since 1.0.0
 */
class Document extends AbstractSimpleObject
{
    private const VALUES = 'values';
    private const TABLES = 'tables';
    private const JSON = 'json';

    /**
     * Get the single values.
     *
     * @return Value[]|null
     */
    public function getValues(): ?array
    {
        return $this->_get(self::VALUES);
    }

    /**
     * Set the single values.
     *
     * @param Value[]|null $values
     * @return void
     */
    public function setValues(?array $values): void
    {
        $this->setData(self::VALUES, $values);
    }

    /**
     * Get the lists.
     *
     * @return Table[]|null
     */
    public function getTables(): ?array
    {
        return $this->_get(self::TABLES);
    }

    /**
     * Set the lists.
     *
     * @param Table[]|null $tables
     * @return void
     */
    public function setTables(?array $tables): void
    {
        $this->setData(self::TABLES, $tables);
    }

    /**
     * Get the formatted JSON.
     *
     * @return string|null
     */
    public function getJson(): ?string
    {
        return $this->_get(self::JSON);
    }

    /**
     * Set the formatted JSON.
     *
     * @param string|null $json
     * @return void
     */
    public function setJson(?string $json): void
    {
        $this->setData(self::JSON, $json);
    }
}
