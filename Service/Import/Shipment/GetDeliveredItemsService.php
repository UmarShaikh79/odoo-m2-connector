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

namespace MageTips\Odoo\Service\Import\Shipment;

use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Reads which SKUs and quantities Odoo deliveries contain.
 *
 * @since 1.0.0
 */
class GetDeliveredItemsService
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
     * Get the delivered items.
     *
     * @param int[] $pickingIds
     * @return array Delivery ID => list of ['sku' => string, 'qty' => float]
     */
    public function execute(array $pickingIds): array
    {
        $moves = $this->odoo->call('stock.move', 'search_read', [
            'domain' => [['picking_id', 'in', $pickingIds], ['state', '=', 'done']],
            'fields' => ['picking_id', 'product_id', 'quantity'],
        ]);
        $skus = $this->skus($moves);
        $quantities = [];
        foreach ($moves as $move) {
            $sku = $skus[(int)$move['product_id'][0]] ?? '';
            $quantity = (float)$move['quantity'];
            if (empty($sku)) {
                continue;
            }

            if ($quantity <= 0) {
                continue;
            }

            $pickingId = (int)$move['picking_id'][0];
            $total = $quantities[$pickingId][$sku] ?? 0;
            $quantities[$pickingId][$sku] = $total + $quantity;
        }

        return $this->toLines($quantities);
    }

    /**
     * Get the SKU of every moved product.
     *
     * @param array $moves
     * @return array<int, string> Product ID => SKU
     */
    private function skus(array $moves): array
    {
        $productIds = [];
        foreach ($moves as $move) {
            $productIds[(int)$move['product_id'][0]] = (int)$move['product_id'][0];
        }

        if (empty($productIds)) {
            return [];
        }

        $products = $this->odoo->call('product.product', 'read', [
            'ids' => array_values($productIds),
            'fields' => ['default_code'],
        ]);
        $skus = [];
        foreach ($products as $product) {
            $skus[(int)$product['id']] = (string)($product['default_code'] ?: '');
        }

        return $skus;
    }

    /**
     * Turn SKU => quantity into message lines.
     *
     * @param array $quantities Delivery ID => SKU => quantity
     * @return array
     */
    private function toLines(array $quantities): array
    {
        $lines = [];
        foreach ($quantities as $pickingId => $items) {
            foreach ($items as $sku => $quantity) {
                $lines[$pickingId][] = ['sku' => (string)$sku, 'qty' => $quantity];
            }
        }

        return $lines;
    }
}
