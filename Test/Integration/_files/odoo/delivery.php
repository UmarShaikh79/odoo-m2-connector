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

// What Odoo answers when it has one validated delivery.
return [
    'stock.picking.fields_get' => [
        'carrier_tracking_ref' => ['type' => 'char'],
        'carrier_id' => ['type' => 'many2one'],
    ],
    'stock.picking.search_read' => [
        ['id' => 3, 'name' => 'WH/OUT/1', 'sale_id' => [900, 'S900'], 'write_date' => '2026-01-02 10:00:00',
            'carrier_tracking_ref' => 'TRACK1', 'carrier_id' => [4, 'DHL']],
    ],
    'sale.order.read' => [['id' => 900, 'client_order_ref' => '100000001']],
    'stock.move.search_read' => [['picking_id' => [3, 'WH'], 'product_id' => [1, 'P'], 'quantity' => 2]],
    'product.product.read' => [['id' => 1, 'default_code' => 'simple']],
];
