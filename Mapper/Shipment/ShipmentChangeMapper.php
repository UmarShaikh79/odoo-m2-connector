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

namespace MageTips\Odoo\Mapper\Shipment;

use MageTips\Odoo\Data\Import\ShipmentChange;

/**
 * Maps a delivery queue message to an object.
 *
 * @since 1.0.0
 */
class ShipmentChangeMapper
{
    /**
     * Map the message. Quantities of the same SKU are added up.
     *
     * @param array $data Validated message
     * @return ShipmentChange
     */
    public function map(array $data): ShipmentChange
    {
        $quantities = [];
        foreach ($data['items'] as $line) {
            $sku = (string)$line['sku'];
            $total = $quantities[$sku] ?? 0;
            $quantities[$sku] = $total + (float)$line['qty'];
        }

        $shipmentChange = new ShipmentChange();
        $shipmentChange->setPicking((string)$data['picking']);
        $shipmentChange->setOrderReference((string)$data['order_ref']);
        $shipmentChange->setWriteDate((string)$data['write_date']);
        $shipmentChange->setQuantities($quantities);
        $shipmentChange->setTrackingNumbers($this->trackingNumbers((string)($data['tracking'] ?? '')));
        $shipmentChange->setCarrier((string)($data['carrier'] ?? ''));

        return $shipmentChange;
    }

    /**
     * Split the tracking reference: Odoo keeps several numbers in one text, separated by commas.
     *
     * @param string $reference
     * @return string[]
     */
    private function trackingNumbers(string $reference): array
    {
        $numbers = array_map('trim', explode(',', $reference));

        return array_values(array_unique(array_filter($numbers, 'strlen')));
    }
}
