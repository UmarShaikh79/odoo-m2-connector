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

namespace MageTips\Odoo\Mapper\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Helper\Data as CatalogHelper;

/**
 * Turns a catalog price into a price without tax, whichever way the shop enters its prices.
 *
 * @since 1.0.0
 */
class NetPriceMapper
{
    /** @var CatalogHelper */
    private $catalogHelper;

    /**
     * @param CatalogHelper $catalogHelper
     */
    public function __construct(
        CatalogHelper $catalogHelper
    ) {
        $this->catalogHelper = $catalogHelper;
    }

    /**
     * Remove the tax from a price.
     *
     * @param ProductInterface $product
     * @param float $price As entered on the product
     * @param int $storeId
     * @return float
     */
    public function map(ProductInterface $product, float $price, int $storeId): float
    {
        $net = $this->catalogHelper->getTaxPrice($product, $price, false, null, null, null, $storeId, null, false);

        return round((float)$net, 4);
    }
}
