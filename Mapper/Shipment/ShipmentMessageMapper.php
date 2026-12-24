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

use MageTips\Odoo\Data\Import\ShipmentMessage;

/**
 * Turns an Odoo delivery into its queue message.
 *
 * @since 1.0.0
 */
class ShipmentMessageMapper
{
    /**
     * Map the values.
     *
     * @param array $picking
     * @param string $reference Magento order number
     * @param array $items
     * @return ShipmentMessage
     */
    public function map(array $picking, string $reference, array $items): ShipmentMessage
    {
        $message = new ShipmentMessage();
        $message->setPicking((string)$picking['name']);
        $message->setOrderReference($reference);
        $message->setWriteDate((string)$picking['write_date']);
        $message->setItems($items);
        // Odoo sends false for an empty field, and nothing at all without its delivery app.
        $message->setTracking((string)($picking['carrier_tracking_ref'] ?? ''));
        $message->setCarrier((string)($picking['carrier_id'][1] ?? ''));

        return $message;
    }
}
