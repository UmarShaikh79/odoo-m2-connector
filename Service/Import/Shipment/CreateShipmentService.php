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
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\ShipmentCommentCreationInterfaceFactory;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\ShipOrderInterface;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Data\Import\ShipmentChange;
use MageTips\Odoo\Mapper\Shipment\ShipmentItemsMapper;
use MageTips\Odoo\Mapper\Shipment\TrackingMapper;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Service\Import\Inventory\RefreshStockService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use Psr\Log\LoggerInterface;

/**
 * Creates a Magento shipment for a delivery validated in Odoo.
 *
 * Keyed by the Odoo delivery name, and ships at most what is still open on the order.
 *
 * @since 1.0.0
 */
class CreateShipmentService
{
    /** @var \MageTips\Odoo\Service\Import\InboundResultService */
    private $results;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orders;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteria;

    /** @var \MageTips\Odoo\Mapper\Shipment\ShipmentItemsMapper */
    private $itemsMapper;

    /** @var \Magento\Sales\Api\ShipOrderInterface */
    private $shipOrder;

    /** @var \Magento\Sales\Api\Data\ShipmentCommentCreationInterfaceFactory */
    private $commentFactory;

    /** @var \MageTips\Odoo\Service\Import\Inventory\RefreshStockService */
    private $refreshStock;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \MageTips\Odoo\Service\Import\Shipment\UpdateShippedDeliveryService */
    private $updateShipped;

    /** @var \MageTips\Odoo\Mapper\Shipment\TrackingMapper */
    private $trackingMapper;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param InboundResultService $results
     * @param StorePayloadService $storePayload
     * @param Json $json
     * @param OrderRepositoryInterface $orders
     * @param SearchCriteriaBuilder $criteria
     * @param ShipmentItemsMapper $itemsMapper
     * @param ShipOrderInterface $shipOrder
     * @param ShipmentCommentCreationInterfaceFactory $commentFactory
     * @param RefreshStockService $refreshStock
     * @param MessageFormatter $formatter
     * @param UpdateShippedDeliveryService $updateShipped
     * @param TrackingMapper $trackingMapper
     * @param LoggerInterface $logger
     */
    public function __construct(
        InboundResultService $results,
        StorePayloadService $storePayload,
        Json $json,
        OrderRepositoryInterface $orders,
        SearchCriteriaBuilder $criteria,
        ShipmentItemsMapper $itemsMapper,
        ShipOrderInterface $shipOrder,
        ShipmentCommentCreationInterfaceFactory $commentFactory,
        RefreshStockService $refreshStock,
        MessageFormatter $formatter,
        UpdateShippedDeliveryService $updateShipped,
        TrackingMapper $trackingMapper,
        LoggerInterface $logger
    ) {
        $this->results = $results;
        $this->storePayload = $storePayload;
        $this->json = $json;
        $this->orders = $orders;
        $this->criteria = $criteria;
        $this->itemsMapper = $itemsMapper;
        $this->shipOrder = $shipOrder;
        $this->commentFactory = $commentFactory;
        $this->refreshStock = $refreshStock;
        $this->formatter = $formatter;
        $this->updateShipped = $updateShipped;
        $this->trackingMapper = $trackingMapper;
        $this->logger = $logger;
    }

    /**
     * Apply one delivery.
     *
     * @param ShipmentChange $change
     * @param string $message Original queue message, kept if it fails
     * @return void
     */
    public function execute(ShipmentChange $change, string $message): void
    {
        $picking = $change->getPicking();
        $writeDate = $change->getWriteDate();
        if ($this->results->isHandled('shipment', $picking, $writeDate)) {
            return;
        }

        $this->storePayload->execute(
            'import',
            'shipment',
            $picking,
            'stock.picking',
            (array)$this->json->unserialize($message)
        );

        try {
            $this->apply($change);
        } catch (\Throwable $e) {
            $error = $this->formatter->encode($e);
            $this->results->record('shipment', $picking, InboundLogInterface::FAILED, $writeDate, $error, $message);
            $this->logger->error('shipment apply failed', ['picking' => $picking, 'exception' => $e]);
        }
    }

    /**
     * Ship the order, or record why there is nothing to do.
     *
     * @param ShipmentChange $change
     * @return void
     */
    private function apply(ShipmentChange $change): void
    {
        if ($this->updateShipped->execute($change)) {
            return;
        }

        $order = $this->findOrder($change->getOrderReference());
        if (!$order) {
            $this->skip($change, __('Order %1 is not in Magento (other sales channel)', $change->getOrderReference()));
            return;
        }

        $items = $this->itemsMapper->map($order, $change);
        if (empty($items)) {
            $this->skip($change, __('Nothing left to ship on the Magento order'));
            return;
        }

        $comment = $this->commentFactory->create()
            ->setComment((string)__('Shipped from Odoo delivery %1', $change->getPicking()))
            ->setIsVisibleOnFront(false);
        $tracks = $this->trackingMapper->mapForNewShipment($change);
        $orderId = (int)$order->getEntityId();
        $shipmentId = (int)$this->shipOrder->execute($orderId, $items, false, true, $comment, $tracks);

        $result = $this->formatter->encode(__('Magento shipment ID %1', $shipmentId));
        $this->results->record(
            'shipment',
            $change->getPicking(),
            InboundLogInterface::APPLIED,
            $change->getWriteDate(),
            $result,
            null,
            $shipmentId
        );

        $skus = array_map('strval', array_keys($change->getQuantities()));
        $this->refreshStock->execute($skus);
    }

    /**
     * Record that a delivery needs no shipment.
     *
     * @param ShipmentChange $change
     * @param \Magento\Framework\Phrase $reason
     * @return void
     */
    private function skip(ShipmentChange $change, \Magento\Framework\Phrase $reason): void
    {
        $encoded = $this->formatter->encode($reason);
        $this->results->record(
            'shipment',
            $change->getPicking(),
            InboundLogInterface::SKIPPED,
            $change->getWriteDate(),
            $encoded
        );
    }

    /**
     * Find the order by its number.
     *
     * @param string $incrementId
     * @return OrderInterface|null
     */
    private function findOrder(string $incrementId): ?OrderInterface
    {
        $criteria = $this->criteria->addFilter('increment_id', $incrementId)->create();
        $orders = $this->orders->getList($criteria)->getItems();
        if (empty($orders)) {
            return null;
        }

        return reset($orders);
    }
}
