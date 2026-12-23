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

namespace MageTips\Odoo\Mapper\Inventory;

use MageTips\Odoo\Data\Import\StockChange;

/**
 * Turns an Odoo product into a stock change.
 *
 * @since 1.0.0
 */
class StockProductMapper
{
    /**
     * Map the values.
     *
     * @param array $product
     * @param string $writeDate
     * @return StockChange
     */
    public function map(array $product, string $writeDate): StockChange
    {
        $stockChange = new StockChange();
        $stockChange->setSku((string)($product['default_code'] ?: ''));
        $stockChange->setQuantity((float)$product['qty_available']);
        $stockChange->setWriteDate($writeDate);

        return $stockChange;
    }
}
