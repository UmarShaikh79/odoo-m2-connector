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

namespace MageTips\Odoo\Data\Product;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * The names of a category and its parents, from the top.
 *
 * @since 1.0.0
 */
class CategoryPath extends AbstractSimpleObject
{
    private const NAMES = 'names';

    /**
     * Get the names.
     *
     * @return string[]|null
     */
    public function getNames(): ?array
    {
        return $this->_get(self::NAMES);
    }

    /**
     * Set the names.
     *
     * @param string[]|null $names
     * @return void
     */
    public function setNames(?array $names): void
    {
        $this->setData(self::NAMES, $names);
    }
}
