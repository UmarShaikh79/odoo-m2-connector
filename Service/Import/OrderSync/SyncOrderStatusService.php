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

use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Import\OrderSync\FindChangedOrdersService;
use MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService;
use MageTips\Odoo\Service\Import\OrderSync\ReportOrderService;
use MageTips\Odoo\System\OrderSyncConfig;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\FlagManager;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Reports what changed on exported orders in Odoo. No Magento order is changed.
 *
 * @since 1.0.0
 */
class SyncOrderStatusService
{
    /** Sale orders that could not be checked, to try again. */
    public const RETRY_FLAG = 'magetips_odoo_sync_retry';

    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\FindChangedOrdersService */
    private $findChanged;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService */
    private $readOrders;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\ReportOrderService */
    private $reportOrder;

    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orders;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \Magento\Framework\FlagManager */
    private $flagManager;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Service\Import\OrderSync\FindChangedOrdersService $findChanged
     * @param \MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService $readOrders
     * @param \MageTips\Odoo\Service\Import\OrderSync\ReportOrderService $reportOrder
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \Magento\Sales\Api\OrderRepositoryInterface $orders
     * @param \Psr\Log\LoggerInterface $logger
     * @param \Magento\Framework\FlagManager $flagManager
     */
    public function __construct(
        OrderSyncConfig $config,
        FindChangedOrdersService $findChanged,
        ReadOdooOrdersService $readOrders,
        ReportOrderService $reportOrder,
        StatusChangeResource $resource,
        OrderRepositoryInterface $orders,
        LoggerInterface $logger,
        FlagManager $flagManager
    ) {
        $this->config = $config;
        $this->findChanged = $findChanged;
        $this->readOrders = $readOrders;
        $this->reportOrder = $reportOrder;
        $this->resource = $resource;
        $this->orders = $orders;
        $this->logger = $logger;
        $this->flagManager = $flagManager;
    }

    /**
     * Look at the changes since the last run.
     *
     * @return int Rows added or changed
     */
    public function execute(): int
    {
        if (!$this->config->isEnabled()) {
            $this->forget();
            return 0;
        }

        $changed = $this->findChanged->execute();
        $earlier = (array)$this->flagManager->getFlagData(self::RETRY_FLAG);
        $ids = array_values(array_unique(array_merge((array)$changed->getIds(), $earlier)));
        $exported = $ids ? $this->resource->fetchExportedOrders($ids) : [];
        $snapshots = $exported ? $this->readOrders->execute(array_keys($exported)) : [];
        $recorded = 0;
        $failed = [];
        foreach ($snapshots as $snapshot) {
            $odooId = (int)$snapshot->getOdooOrderId();
            try {
                $recorded += $this->reportOrder->execute($this->orders->get($exported[$odooId]), $snapshot);
            } catch (NoSuchEntityException) {
                continue;
            } catch (\Exception $e) {
                // One broken order must not stop the others.
                $failed[] = $odooId;
                $this->logger->error('order status check failed', ['odoo_order_id' => $odooId, 'exception' => $e]);
            }
        }

        $this->flagManager->saveFlag(self::RETRY_FLAG, $failed);
        $this->findChanged->commit($changed);

        return $recorded;
    }

    /**
     * Drop the markers, so switching on again starts from that moment.
     *
     * @return void
     */
    private function forget(): void
    {
        $this->findChanged->reset();
        if ($this->flagManager->getFlagData(self::RETRY_FLAG) === null) {
            return;
        }

        $this->flagManager->deleteFlag(self::RETRY_FLAG);
    }
}
