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

namespace MageTips\Odoo\Service\Export\Inventory;

use MageTips\Odoo\Exception\InventoryException;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Sets the on-hand quantity of one SKU in Odoo, as an inventory adjustment.
 *
 * @since 1.0.0
 */
class SendStockService
{
    /** Without it Odoo does not accept a counted quantity. */
    private const CONTEXT = ['inventory_mode' => true];

    /** @var OdooClient */
    private $odoo;

    /** @var StorePayloadService */
    private $storePayload;

    /**
     * @param OdooClient $odoo
     * @param StorePayloadService $storePayload
     */
    public function __construct(
        OdooClient $odoo,
        StorePayloadService $storePayload
    ) {
        $this->odoo = $odoo;
        $this->storePayload = $storePayload;
    }

    /**
     * Set the quantity.
     *
     * @param string $sku
     * @param float $quantity
     * @param int $locationId
     * @return void
     * @throws InventoryException The SKU is unknown or Odoo did not take the quantity
     */
    public function execute(string $sku, float $quantity, int $locationId): void
    {
        $products = $this->odoo->call('product.product', 'search', [
            'domain' => [['default_code', '=', $sku]],
            'limit' => 1,
        ]);
        if (empty($products)) {
            throw new InventoryException(__('Odoo has no product with the SKU %1', $sku));
        }

        $productId = (int)$products[0];
        $payload = ['product_id' => $productId, 'location_id' => $locationId, 'inventory_quantity' => $quantity];
        $this->storePayload->execute('export', 'stock', $sku, 'stock.quant', $payload);

        $quantId = $this->writeCount($payload);
        $this->odoo->call('stock.quant', 'action_apply_inventory', ['ids' => [$quantId]]);

        $quants = $this->odoo->call('stock.quant', 'read', ['ids' => [$quantId], 'fields' => ['quantity']]);
        // Odoo answers with a question instead of applying when something else changed the stock meanwhile.
        if (abs((float)($quants[0]['quantity'] ?? 0) - $quantity) > 0.001) {
            throw new InventoryException(__('Odoo did not apply the quantity of %1', $sku));
        }
    }

    /**
     * Enter the counted quantity on the quant of the location, creating it if there is none.
     *
     * @param array $payload
     * @return int stock.quant ID
     */
    private function writeCount(array $payload): int
    {
        $ids = $this->odoo->call('stock.quant', 'search', [
            'domain' => [
                ['product_id', '=', $payload['product_id']],
                ['location_id', '=', $payload['location_id']],
                ['lot_id', '=', false],
                ['package_id', '=', false],
                ['owner_id', '=', false],
            ],
            'limit' => 1,
        ]);
        if (empty($ids)) {
            $created = $this->odoo->call('stock.quant', 'create', [
                'vals_list' => [$payload],
                'context' => self::CONTEXT,
            ]);

            return (int)$created[0];
        }

        $this->odoo->call('stock.quant', 'write', [
            'ids' => [(int)$ids[0]],
            'vals' => ['inventory_quantity' => $payload['inventory_quantity']],
            'context' => self::CONTEXT,
        ]);

        return (int)$ids[0];
    }
}
