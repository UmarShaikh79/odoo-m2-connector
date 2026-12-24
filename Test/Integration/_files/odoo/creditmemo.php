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

return [
    'sale.order.search_read' => [[
        'id' => 900,
        'name' => 'S00900',
        'partner_id' => [101, 'Buyer'],
        'partner_invoice_id' => [102, 'Buyer invoice'],
        'picking_ids' => [],
    ]],
    'res.currency.search' => [1],
    'product.product.search' => [42],
    'account.move.create' => [700],
    'account.move.read' => [['amount_total' => 100.0]],
];
