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

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\ShipmentItemCreationInterfaceFactory;
use MageTips\Odoo\Data\Import\ShipmentChange;

/**
 * Maps delivered quantities to Magento shipment items.
 *
 * @since 1.0.0
 */
class ShipmentItemsMapper
{
    /** @var \Magento\Sales\Api\Data\ShipmentItemCreationInterfaceFactory */
    private $itemFactory;

    /**
     * @param ShipmentItemCreationInterfaceFactory $itemFactory
     */
    public function __construct(ShipmentItemCreationInterfaceFactory $itemFactory)
    {
        $this->itemFactory = $itemFactory;
    }

    /**
     * Map the items, shipping at most what is still open on the order.
     *
     * @param OrderInterface $order
     * @param ShipmentChange $change
     * @return \Magento\Sales\Api\Data\ShipmentItemCreationInterface[]
     */
    public function map(OrderInterface $order, ShipmentChange $change): array
    {
        $wanted = $change->getQuantities();
        $items = [];
        foreach ($order->getItems() as $orderItem) {
            if ($orderItem->getParentItemId()) {
                continue;
            }

            if (!isset($wanted[$orderItem->getSku()])) {
                continue;
            }

            $quantity = min($wanted[$orderItem->getSku()], (float)$orderItem->getQtyToShip());
            if ($quantity <= 0) {
                continue;
            }

            $items[] = $this->itemFactory->create()
                ->setOrderItemId((int)$orderItem->getItemId())
                ->setQty($quantity);
        }

        return $items;
    }
}
