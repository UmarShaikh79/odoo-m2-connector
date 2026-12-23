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

namespace MageTips\Odoo\Service\Odoo;

use MageTips\Odoo\Exception\ProductException;

/**
 * Finds the Odoo product of a SKU.
 *
 * @since 1.0.0
 */
class GetProductIdService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(OdooClient $odoo)
    {
        $this->odoo = $odoo;
    }

    /**
     * Get the Odoo product ID.
     *
     * @param string $sku
     * @return int
     * @throws ProductException
     */
    public function execute(string $sku): int
    {
        $ids = $this->odoo->call('product.product', 'search', [
            'domain' => [['default_code', '=', $sku]],
            'limit' => 1,
        ]);
        if (empty($ids)) {
            throw new ProductException(__('Unknown SKU in Odoo: %1', $sku));
        }

        return (int)$ids[0];
    }
}
