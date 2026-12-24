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

namespace MageTips\Odoo\Service\Export\Adjustment;

use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;

/**
 * Creates the return receipt for items that go back to stock. The warehouse validates it. Safe to call twice.
 *
 * @since 1.0.0
 */
class CreateReturnService
{
    /** The first version whose stock moves have no "name". */
    private const FIRST_UNNAMED_MOVE_VERSION = 19;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Odoo\GetProductIdService */
    private $getProductId;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param OdooClient $odoo
     * @param GetProductIdService $getProductId
     * @param StorePayloadService $storePayload
     * @param Config $config
     */
    public function __construct(
        OdooClient $odoo,
        GetProductIdService $getProductId,
        StorePayloadService $storePayload,
        Config $config
    ) {
        $this->odoo = $odoo;
        $this->getProductId = $getProductId;
        $this->storePayload = $storePayload;
        $this->config = $config;
    }

    /**
     * Create the receipt for what Odoo has delivered.
     *
     * @param string $number Credit memo number
     * @param array $sale Odoo sale order
     * @param float[] $items SKU => quantity
     * @return void
     */
    public function execute(string $number, array $sale, array $items): void
    {
        if (empty($sale['picking_ids'])) {
            return;
        }

        $origin = sprintf('Magento credit memo %s / %s', $number, $sale['name']);
        $existing = $this->odoo->call('stock.picking', 'search', [
            'domain' => [['origin', '=', $origin], ['state', '!=', 'cancel']],
            'limit' => 1,
        ]);
        if (!empty($existing)) {
            return;
        }

        $deliveries = $this->odoo->call('stock.picking', 'search_read', [
            'domain' => [
                ['id', 'in', $sale['picking_ids']],
                ['state', '=', 'done'],
                ['picking_type_code', '=', 'outgoing'],
            ],
            'fields' => ['partner_id', 'picking_type_id'],
        ]);
        if (empty($deliveries)) {
            return;
        }

        $delivered = $this->odoo->call('stock.move', 'search_read', [
            'domain' => [['picking_id', 'in', array_column($deliveries, 'id')], ['state', '=', 'done']],
            'fields' => ['product_id', 'quantity', 'location_id', 'location_dest_id'],
        ]);
        $moves = $this->buildMoves($delivered, $items, $origin);
        if (empty($moves)) {
            return;
        }

        $this->create($number, $origin, $deliveries[0], $moves);
    }

    /**
     * Turn delivered moves back, up to what was delivered and not yet returned.
     *
     * @param array $delivered
     * @param float[] $items SKU => quantity
     * @param string $origin
     * @return array
     */
    private function buildMoves(array $delivered, array $items, string $origin): array
    {
        $returned = $this->returnedQuantities(array_column($delivered, 'id'));
        $wanted = [];
        foreach ($items as $sku => $quantity) {
            $productId = $this->getProductId->execute((string)$sku);
            $wanted[$productId] = (float)$quantity;
        }

        $moves = [];
        foreach ($delivered as $move) {
            $productId = (int)$move['product_id'][0];
            $available = (float)$move['quantity'] - ($returned[(int)$move['id']] ?? 0.0);
            $quantity = min($available, $wanted[$productId] ?? 0.0);
            if ($quantity <= 0) {
                continue;
            }

            $wanted[$productId] -= $quantity;
            $values = [
                'product_id' => $productId,
                'product_uom_qty' => $quantity,
                'location_id' => (int)$move['location_dest_id'][0],
                'location_dest_id' => (int)$move['location_id'][0],
                'origin_returned_move_id' => (int)$move['id'],
                // Lowers the delivered quantity of the sale order line.
                'to_refund' => true,
            ];
            if ($this->config->getOdooVersion() < self::FIRST_UNNAMED_MOVE_VERSION) {
                $values['name'] = $origin;
            }

            $moves[] = $values;
        }

        return $moves;
    }

    /**
     * Quantities that already have a return.
     *
     * @param int[] $moveIds
     * @return float[] Delivered move ID => quantity
     */
    private function returnedQuantities(array $moveIds): array
    {
        $returns = $this->odoo->call('stock.move', 'search_read', [
            'domain' => [['origin_returned_move_id', 'in', $moveIds], ['state', '!=', 'cancel']],
            'fields' => ['origin_returned_move_id', 'product_uom_qty'],
        ]);
        $quantities = [];
        foreach ($returns as $return) {
            $moveId = (int)$return['origin_returned_move_id'][0];
            $quantities[$moveId] = ($quantities[$moveId] ?? 0.0) + (float)$return['product_uom_qty'];
        }

        return $quantities;
    }

    /**
     * Create and confirm the receipt.
     *
     * @param string $number
     * @param string $origin
     * @param array $delivery
     * @param array $moves
     * @return void
     */
    private function create(string $number, string $origin, array $delivery, array $moves): void
    {
        $types = $this->odoo->call('stock.picking.type', 'read', [
            'ids' => [(int)$delivery['picking_type_id'][0]],
            'fields' => ['return_picking_type_id'],
        ]);
        $returnType = (int)($types[0]['return_picking_type_id'][0] ?? $delivery['picking_type_id'][0]);
        $commands = [];
        foreach ($moves as $move) {
            $commands[] = [0, 0, $move];
        }

        $payload = [
            'picking_type_id' => $returnType,
            'partner_id' => $delivery['partner_id'][0] ?? false,
            'origin' => $origin,
            'location_id' => $moves[0]['location_id'],
            'location_dest_id' => $moves[0]['location_dest_id'],
            'move_ids' => $commands,
        ];
        $this->storePayload->execute('export', 'return', $number, 'stock.picking', $payload);
        $created = $this->odoo->call('stock.picking', 'create', ['vals_list' => [$payload]]);
        $this->odoo->call('stock.picking', 'action_confirm', ['ids' => [(int)$created[0]]]);
    }
}
