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

namespace MageTips\Odoo\Api;

/**
 * Remembers which quantity of each SKU was last sent to Odoo.
 *
 * @api
 * @since 1.0.0
 */
interface StockSyncRepositoryInterface
{
    /**
     * Get the SKUs whose quantity has to be sent.
     *
     * @param string $sourceCode Magento inventory source
     * @param string $location Odoo location setting
     * @param int $limit
     * @return array<string, float> SKU to quantity
     */
    public function getChanged(string $sourceCode, string $location, int $limit): array;

    /**
     * Remember the result of one SKU.
     *
     * @param string $sku
     * @param float $quantity
     * @param string $location
     * @param string|null $error A failed SKU is tried again after an hour
     * @return void
     */
    public function save(string $sku, float $quantity, string $location, ?string $error = null): void;

    /**
     * Forget everything, so all quantities are sent again.
     *
     * @return void
     */
    public function clear(): void;
}
