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
 * A list inside a payload, such as the order lines.
 *
 * @since 1.0.0
 */
class Table extends AbstractSimpleObject
{
    private const TITLE = 'title';
    private const COLUMNS = 'columns';
    private const ROWS = 'rows';

    /**
     * Get the title.
     *
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return $this->_get(self::TITLE);
    }

    /**
     * Set the title.
     *
     * @param string|null $title
     * @return void
     */
    public function setTitle(?string $title): void
    {
        $this->setData(self::TITLE, $title);
    }

    /**
     * Get the column titles.
     *
     * @return string[]|null
     */
    public function getColumns(): ?array
    {
        return $this->_get(self::COLUMNS);
    }

    /**
     * Set the column titles.
     *
     * @param string[]|null $columns
     * @return void
     */
    public function setColumns(?array $columns): void
    {
        $this->setData(self::COLUMNS, $columns);
    }

    /**
     * Get the rows.
     *
     * @return Value[][]|null
     */
    public function getRows(): ?array
    {
        return $this->_get(self::ROWS);
    }

    /**
     * Set the rows.
     *
     * @param Value[][]|null $rows
     * @return void
     */
    public function setRows(?array $rows): void
    {
        $this->setData(self::ROWS, $rows);
    }
}
