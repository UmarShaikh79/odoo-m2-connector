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

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\ShipmentRepositoryInterface;
use Magento\Sales\Api\ShipmentTrackRepositoryInterface;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Data\Import\ShipmentChange;
use MageTips\Odoo\Mapper\Shipment\TrackingMapper;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Service\Message\MessageFormatter;

/**
 * Handles a delivery that changed after it was shipped in Magento, for example when its tracking number
 * was entered later. It never ships a second time.
 *
 * @since 1.0.0
 */
class UpdateShippedDeliveryService
{
    /** @var \MageTips\Odoo\Service\Import\InboundResultService */
    private $results;

    /** @var \Magento\Sales\Api\ShipmentRepositoryInterface */
    private $shipments;

    /** @var \Magento\Sales\Api\ShipmentTrackRepositoryInterface */
    private $tracks;

    /** @var \MageTips\Odoo\Mapper\Shipment\TrackingMapper */
    private $trackingMapper;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteria;

    /**
     * @param InboundResultService $results
     * @param ShipmentRepositoryInterface $shipments
     * @param ShipmentTrackRepositoryInterface $tracks
     * @param TrackingMapper $trackingMapper
     * @param MessageFormatter $formatter
     * @param SearchCriteriaBuilder $criteria
     */
    public function __construct(
        InboundResultService $results,
        ShipmentRepositoryInterface $shipments,
        ShipmentTrackRepositoryInterface $tracks,
        TrackingMapper $trackingMapper,
        MessageFormatter $formatter,
        SearchCriteriaBuilder $criteria
    ) {
        $this->results = $results;
        $this->shipments = $shipments;
        $this->tracks = $tracks;
        $this->trackingMapper = $trackingMapper;
        $this->formatter = $formatter;
        $this->criteria = $criteria;
    }

    /**
     * Add missing tracking numbers if the delivery was shipped before.
     *
     * @param ShipmentChange $change
     * @return bool False if the delivery still has to be shipped
     */
    public function execute(ShipmentChange $change): bool
    {
        $record = $this->results->find('shipment', $change->getPicking());
        if (!$record) {
            return false;
        }

        $shipmentId = $record->getShipmentId();
        if ($shipmentId) {
            $this->addTracking($change, $shipmentId);
            $this->record($change, __('Tracking checked on Magento shipment ID %1', $shipmentId));

            return true;
        }

        // Shipped by an earlier version, which did not keep the shipment ID.
        if ($record->getStatus() !== InboundLogInterface::APPLIED) {
            return false;
        }

        $this->record($change, __('This delivery was already shipped'));

        return true;
    }

    /**
     * Save the tracking numbers the shipment does not have yet.
     *
     * @param ShipmentChange $change
     * @param int $shipmentId
     * @return void
     */
    private function addTracking(ShipmentChange $change, int $shipmentId): void
    {
        $shipment = $this->shipments->get($shipmentId);
        $known = $this->savedNumbers($shipmentId);
        foreach (array_diff($change->getTrackingNumbers(), $known) as $number) {
            $this->tracks->save($this->trackingMapper->mapForShipment($change, $shipment, $number));
        }
    }

    /**
     * Read the saved numbers. The loaded shipment may hold an older list.
     *
     * @param int $shipmentId
     * @return string[]
     */
    private function savedNumbers(int $shipmentId): array
    {
        $criteria = $this->criteria->addFilter('parent_id', $shipmentId)->create();
        $numbers = [];
        foreach ($this->tracks->getList($criteria)->getItems() as $track) {
            $numbers[] = (string)$track->getTrackNumber();
        }

        return $numbers;
    }

    /**
     * Record that this version of the delivery is handled.
     *
     * @param ShipmentChange $change
     * @param \Magento\Framework\Phrase $result
     * @return void
     */
    private function record(ShipmentChange $change, \Magento\Framework\Phrase $result): void
    {
        $this->results->record(
            'shipment',
            $change->getPicking(),
            InboundLogInterface::APPLIED,
            $change->getWriteDate(),
            $this->formatter->encode($result)
        );
    }
}
