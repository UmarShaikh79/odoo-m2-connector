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
 * Maps a stock queue message to an object.
 *
 * @since 1.0.0
 */
class StockChangeMapper
{
    /**
     * Map the message.
     *
     * @param array $data Validated message
     * @return StockChange
     */
    public function map(array $data): StockChange
    {
        $stockChange = new StockChange();
        $stockChange->setSku((string)$data['sku']);
        $stockChange->setQuantity((float)$data['qty']);
        $stockChange->setWriteDate((string)$data['write_date']);

        return $stockChange;
    }
}
