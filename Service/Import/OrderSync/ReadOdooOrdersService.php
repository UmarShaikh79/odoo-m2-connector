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

namespace MageTips\Odoo\Service\Import\OrderSync;

use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Mapper\OrderSync\SnapshotMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Reads the current state of sale orders.
 *
 * @since 1.0.0
 */
class ReadOdooOrdersService
{
    private const PAGE_SIZE = 200;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\OrderSync\SnapshotMapper */
    private $snapshotMapper;

    /**
     * @param \MageTips\Odoo\Service\Odoo\OdooClient $odoo
     * @param \MageTips\Odoo\Mapper\OrderSync\SnapshotMapper $snapshotMapper
     */
    public function __construct(
        OdooClient $odoo,
        SnapshotMapper $snapshotMapper
    ) {
        $this->odoo = $odoo;
        $this->snapshotMapper = $snapshotMapper;
    }

    /**
     * Read the sale orders with their invoices.
     *
     * @param int[] $ids Sale order IDs
     * @return OdooOrderSnapshot[]
     */
    public function execute(array $ids): array
    {
        $fields = ['state', 'amount_total', 'invoice_ids'];
        // The delivery status only exists when the Odoo Inventory app is installed.
        $known = $this->odoo->call('sale.order', 'fields_get', ['allfields' => ['delivery_status']]);
        if (isset($known['delivery_status'])) {
            $fields[] = 'delivery_status';
        }

        $snapshots = [];
        foreach (array_chunk($ids, self::PAGE_SIZE) as $page) {
            $sales = $this->odoo->call('sale.order', 'read', ['ids' => $page, 'fields' => $fields]);
            $moves = $this->readMoves($sales);
            foreach ($sales as $sale) {
                $own = array_intersect_key($moves, array_flip($sale['invoice_ids']));
                $snapshots[] = $this->snapshotMapper->map($sale, array_values($own));
            }
        }

        return $snapshots;
    }

    /**
     * Read the invoices and credit notes of the orders.
     *
     * @param array $sales
     * @return array<int, array> Record ID => record
     */
    private function readMoves(array $sales): array
    {
        $ids = array_merge([], ...array_column($sales, 'invoice_ids'));
        if (empty($ids)) {
            return [];
        }

        $moves = $this->odoo->call('account.move', 'read', [
            'ids' => array_values(array_unique($ids)),
            'fields' => ['move_type', 'state', 'payment_state', 'amount_total'],
        ]);

        return array_column($moves, null, 'id');
    }
}
