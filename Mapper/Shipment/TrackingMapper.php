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

use Magento\Sales\Api\Data\ShipmentInterface;
use Magento\Sales\Api\Data\ShipmentTrackCreationInterface;
use Magento\Sales\Api\Data\ShipmentTrackCreationInterfaceFactory;
use Magento\Sales\Api\Data\ShipmentTrackInterface;
use Magento\Sales\Api\Data\ShipmentTrackInterfaceFactory;
use MageTips\Odoo\Data\Import\ShipmentChange;

/**
 * Turns the tracking numbers of an Odoo delivery into Magento tracks.
 *
 * @since 1.0.0
 */
class TrackingMapper
{
    private const CARRIER_CODE = 'custom';

    /** @var \Magento\Sales\Api\Data\ShipmentTrackCreationInterfaceFactory */
    private $creationFactory;

    /** @var \Magento\Sales\Api\Data\ShipmentTrackInterfaceFactory */
    private $trackFactory;

    /**
     * @param ShipmentTrackCreationInterfaceFactory $creationFactory
     * @param ShipmentTrackInterfaceFactory $trackFactory
     */
    public function __construct(
        ShipmentTrackCreationInterfaceFactory $creationFactory,
        ShipmentTrackInterfaceFactory $trackFactory
    ) {
        $this->creationFactory = $creationFactory;
        $this->trackFactory = $trackFactory;
    }

    /**
     * Get the tracks of a shipment that is about to be created.
     *
     * @param ShipmentChange $change
     * @return ShipmentTrackCreationInterface[]
     */
    public function mapForNewShipment(ShipmentChange $change): array
    {
        $tracks = [];
        foreach ($change->getTrackingNumbers() as $number) {
            $track = $this->creationFactory->create();
            $track->setTrackNumber($number);
            $track->setTitle($this->title($change));
            $track->setCarrierCode(self::CARRIER_CODE);
            $tracks[] = $track;
        }

        return $tracks;
    }

    /**
     * Get one track for an existing shipment.
     *
     * @param ShipmentChange $change
     * @param ShipmentInterface $shipment
     * @param string $number
     * @return ShipmentTrackInterface
     */
    public function mapForShipment(
        ShipmentChange $change,
        ShipmentInterface $shipment,
        string $number
    ): ShipmentTrackInterface {
        $track = $this->trackFactory->create();
        $track->setParentId((int)$shipment->getEntityId());
        $track->setOrderId((int)$shipment->getOrderId());
        $track->setTrackNumber($number);
        $track->setTitle($this->title($change));
        $track->setCarrierCode(self::CARRIER_CODE);

        return $track;
    }

    /**
     * Get the name shown next to the number.
     *
     * @param ShipmentChange $change
     * @return string
     */
    private function title(ShipmentChange $change): string
    {
        return $change->getCarrier() ?: (string)__('Carrier');
    }
}
