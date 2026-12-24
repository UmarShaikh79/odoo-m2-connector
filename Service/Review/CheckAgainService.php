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

namespace MageTips\Odoo\Service\Review;

use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Exception\OrderSyncException;
use Psr\Log\LoggerInterface;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Import\OrderSync\LoadOrderService;
use MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService;
use MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService;
use MageTips\Odoo\Service\Import\OrderSync\ReportOrderService;
use MageTips\Odoo\System\Config\Source\SyncResult;
use MageTips\Odoo\System\OrderSyncConfig;

/**
 * Checks the order of a held change again, with what Odoo says now.
 *
 * @since 1.0.0
 */
class CheckAgainService
{
    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService */
    private $readOrders;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\LoadOrderService */
    private $loadOrder;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\ReportOrderService */
    private $reportOrder;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService */
    private $publishQueued;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService $readOrders
     * @param \MageTips\Odoo\Service\Import\OrderSync\LoadOrderService $loadOrder
     * @param \MageTips\Odoo\Service\Import\OrderSync\ReportOrderService $reportOrder
     * @param \MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService $publishQueued
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        OrderSyncConfig $config,
        StatusChangeResource $resource,
        ReadOdooOrdersService $readOrders,
        LoadOrderService $loadOrder,
        ReportOrderService $reportOrder,
        PublishQueuedChangesService $publishQueued,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->readOrders = $readOrders;
        $this->loadOrder = $loadOrder;
        $this->reportOrder = $reportOrder;
        $this->publishQueued = $publishQueued;
        $this->logger = $logger;
    }

    /**
     * Read the orders of the held changes from Odoo and apply the current rules.
     *
     * @param int[] $ids
     * @return int Orders checked
     * @throws OrderSyncException If none of the changes is held or no order could be checked
     */
    public function execute(array $ids): int
    {
        if (!$this->config->isEnabled()) {
            throw new OrderSyncException(__('Following order changes from Odoo is switched off'));
        }

        $held = $this->getHeldByOrder($ids);
        if (!$held) {
            throw new OrderSyncException(__('Only a held change can be checked again'));
        }

        $odooIds = array_map(fn (array $rows): int => (int)$rows[0]['odoo_order_id'], $held);
        $orderIds = array_flip($odooIds);
        $checked = 0;
        foreach ($this->readOrders->execute(array_values($odooIds)) as $snapshot) {
            $orderId = $orderIds[(int)$snapshot->getOdooOrderId()];
            try {
                $this->check($orderId, $held[$orderId], $snapshot);
                $checked++;
            } catch (\Exception $e) {
                // One broken order must not stop the others.
                $this->logger->error('check again failed', ['order_id' => $orderId, 'exception' => $e]);
            }
        }

        $this->publishQueued->execute();
        if (!$checked) {
            throw new OrderSyncException(__('The order could not be checked. See the Odoo log.'));
        }

        return $checked;
    }

    /**
     * Apply the current rules to one order again.
     *
     * @param int $orderId
     * @param array[] $rows Its held rows
     * @param OdooOrderSnapshot $snapshot
     * @return void
     */
    private function check(int $orderId, array $rows, OdooOrderSnapshot $snapshot): void
    {
        foreach ($rows as $row) {
            $this->resource->resetFailed((int)$row['entity_id']);
        }

        $this->reportOrder->execute($this->loadOrder->execute($orderId), $snapshot);
    }

    /**
     * Group the held rows by their Magento order.
     *
     * @param int[] $ids
     * @return array<int, array[]>
     */
    private function getHeldByOrder(array $ids): array
    {
        $held = [];
        foreach ($ids as $id) {
            $row = $this->resource->fetchById((int)$id);
            if (($row['result'] ?? '') !== SyncResult::HOLD) {
                continue;
            }

            $held[(int)$row['order_id']][] = $row;
        }

        return $held;
    }
}
