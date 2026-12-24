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

use Magento\Framework\FlagManager;
use MageTips\Odoo\Data\Import\PollResult;
use MageTips\Odoo\Data\Import\ShipmentMessage;
use MageTips\Odoo\Mapper\Import\PollResultMapper;
use MageTips\Odoo\Mapper\Shipment\ShipmentMessageMapper;
use MageTips\Odoo\Queue\Publisher\InboundPublisher;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Odoo\ReadAllRecordsService;

/**
 * Queues the deliveries validated in Odoo.
 *
 * The watermark only moves after every message was published, so a crash or an outage means "poll again".
 *
 * @since 1.0.0
 */
class PollShipmentsService
{
    private const EPOCH = '1970-01-01 00:00:00';

    /** Saved position: the newest Odoo write_date already read. */
    private const CURSOR_FLAG = 'magetips_odoo_cursor_shipment';

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Odoo\ReadAllRecordsService */
    private $readAll;

    /** @var \MageTips\Odoo\Service\Import\Shipment\GetDeliveredItemsService */
    private $getDeliveredItems;

    /** @var \MageTips\Odoo\Service\Import\InboundResultService */
    private $results;

    /** @var \Magento\Framework\FlagManager */
    private $flagManager;

    /** @var \MageTips\Odoo\Queue\Publisher\InboundPublisher */
    private $publisher;

    /** @var \MageTips\Odoo\Mapper\Import\PollResultMapper */
    private $resultMapper;

    /** @var \MageTips\Odoo\Mapper\Shipment\ShipmentMessageMapper */
    private $messageMapper;

    /** @var \MageTips\Odoo\Service\Import\Shipment\GetTrackingFieldsService */
    private $getTrackingFields;

    /**
     * @param OdooClient $odoo
     * @param ReadAllRecordsService $readAll
     * @param GetDeliveredItemsService $getDeliveredItems
     * @param InboundResultService $results
     * @param FlagManager $flagManager
     * @param InboundPublisher $publisher
     * @param ShipmentMessageMapper $messageMapper
     * @param PollResultMapper $resultMapper
     * @param GetTrackingFieldsService $getTrackingFields
     */
    public function __construct(
        OdooClient $odoo,
        ReadAllRecordsService $readAll,
        GetDeliveredItemsService $getDeliveredItems,
        InboundResultService $results,
        FlagManager $flagManager,
        InboundPublisher $publisher,
        ShipmentMessageMapper $messageMapper,
        PollResultMapper $resultMapper,
        GetTrackingFieldsService $getTrackingFields
    ) {
        $this->odoo = $odoo;
        $this->readAll = $readAll;
        $this->getDeliveredItems = $getDeliveredItems;
        $this->results = $results;
        $this->flagManager = $flagManager;
        $this->publisher = $publisher;
        $this->messageMapper = $messageMapper;
        $this->resultMapper = $resultMapper;
        $this->getTrackingFields = $getTrackingFields;
    }

    /**
     * Queue every delivery since the last run.
     *
     * @param int $pageSize
     * @return PollResult
     */
    public function execute(int $pageSize = 200): PollResult
    {
        $cursor = $this->flagManager->getFlagData(self::CURSOR_FLAG) ?? self::EPOCH;
        $fields = array_merge(['name', 'sale_id', 'write_date'], $this->getTrackingFields->execute());
        $pickings = $this->readAll->execute('stock.picking', [
            'domain' => [
                ['state', '=', 'done'],
                ['picking_type_code', '=', 'outgoing'],
                ['sale_id', '!=', false],
                ['write_date', '>=', $cursor],
            ],
            'fields' => $fields,
        ], $pageSize);
        if (empty($pickings)) {
            return $this->resultMapper->map(0, 0);
        }

        $references = $this->orderReferences($pickings);
        $items = $this->getDeliveredItems->execute($this->ids($pickings));
        $watermark = $cursor;
        $published = 0;
        $unchanged = 0;
        foreach ($pickings as $picking) {
            $watermark = max($watermark, (string)$picking['write_date']);
            $reference = $references[(int)$picking['sale_id'][0]] ?? '';
            $lines = $items[(int)$picking['id']] ?? [];
            $message = $this->messageMapper->map($picking, $reference, $lines);
            if ($this->publish($message)) {
                $published++;
                continue;
            }

            $unchanged++;
        }

        $this->flagManager->saveFlag(self::CURSOR_FLAG, $watermark);

        return $this->resultMapper->map($published, $unchanged);
    }

    /**
     * Get the record IDs.
     *
     * @param array $records
     * @return int[]
     */
    private function ids(array $records): array
    {
        $ids = [];
        foreach ($records as $record) {
            $ids[] = (int)$record['id'];
        }

        return $ids;
    }

    /**
     * Get the Magento order number of each Odoo sale order.
     *
     * @param array $pickings
     * @return array<int, string> Sale order ID => order number
     */
    private function orderReferences(array $pickings): array
    {
        $saleIds = [];
        foreach ($pickings as $picking) {
            $saleIds[(int)$picking['sale_id'][0]] = (int)$picking['sale_id'][0];
        }

        $sales = $this->odoo->call('sale.order', 'read', [
            'ids' => array_values($saleIds),
            'fields' => ['client_order_ref'],
        ]);
        $references = [];
        foreach ($sales as $sale) {
            $references[(int)$sale['id']] = (string)($sale['client_order_ref'] ?: '');
        }

        return $references;
    }

    /**
     * Queue one delivery, unless there is nothing to ship or it was already handled.
     *
     * @param ShipmentMessage $message
     * @return bool True if queued
     */
    private function publish(ShipmentMessage $message): bool
    {
        if (empty($message->getOrderReference())) {
            return false;
        }

        if (empty($message->getItems())) {
            return false;
        }

        if ($this->results->isHandled('shipment', $message->getPicking(), $message->getWriteDate())) {
            return false;
        }

        $this->publisher->publish($this->publisher::TOPIC_SHIPMENT, $message->__toArray());

        return true;
    }
}
