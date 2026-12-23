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

// What Odoo answers while an order is exported.
return [
    'res.currency.search' => [1],
    'product.pricelist.search' => [3],
    'product.product.search' => [42],
    'res.country.search' => [57],
    'res.country.state.search' => [5],
    'res.partner.create' => [101],
    'sale.order.create' => [900],
    'sale.order.read' => [['amount_total' => 100.0]],
];
