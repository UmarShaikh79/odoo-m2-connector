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
    'product.product.search_read' => [],
    'product.product.create' => [41],
    'product.product.write' => true,
    'res.company.search_read' => [['id' => 1, 'currency_id' => [1, 'USD']]],
    'res.currency.search' => [1],
    'product.pricelist.search' => [6],
    'product.pricelist.item.search' => [70],
    'product.pricelist.item.unlink' => true,
    'product.pricelist.item.create' => [71],
];
