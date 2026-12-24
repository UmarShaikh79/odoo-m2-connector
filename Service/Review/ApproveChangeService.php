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

use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Queue\Publisher\OrderStatusPublisher;
use MageTips\Odoo\Service\Import\OrderSync\LoadOrderService;
use MageTips\Odoo\System\Config\Source\ApplyState;
use MageTips\Odoo\System\Config\Source\SyncAction;
use MageTips\Odoo\System\Config\Source\SyncResult;
use MageTips\Odoo\System\OrderSyncConfig;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;

/**
 * Approves a held change, so that it is written to the order.
 *
 * @since 1.0.0
 */
class ApproveChangeService
{
    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\LoadOrderService */
    private $loadOrder;

    /** @var \MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator */
    private $applyValidator;

    /** @var \MageTips\Odoo\Queue\Publisher\OrderStatusPublisher */
    private $publisher;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \MageTips\Odoo\Service\Import\OrderSync\LoadOrderService $loadOrder
     * @param \MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator $applyValidator
     * @param \MageTips\Odoo\Queue\Publisher\OrderStatusPublisher $publisher
     */
    public function __construct(
        OrderSyncConfig $config,
        StatusChangeResource $resource,
        LoadOrderService $loadOrder,
        ApplyChangeValidator $applyValidator,
        OrderStatusPublisher $publisher
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->loadOrder = $loadOrder;
        $this->applyValidator = $applyValidator;
        $this->publisher = $publisher;
    }

    /**
     * Queue the held change for writing.
     *
     * @param int $id
     * @param string $user
     * @return void
     * @throws OrderSyncException If the change cannot be approved
     */
    public function execute(int $id, string $user): void
    {
        if (!$this->config->isEnabled()) {
            throw new OrderSyncException(__('Following order changes from Odoo is switched off'));
        }

        $row = $this->resource->fetchById($id);
        if (!$row) {
            throw new OrderSyncException(__('The change was not found'));
        }

        $order = $this->loadOrder->execute((int)$row['order_id']);
        if ($this->config->getRule((string)$row['situation'], (int)$order->getStoreId())->getAction()
            !== SyncAction::UPDATE
        ) {
            throw new OrderSyncException(__('The rule for this change is not "Update order"'));
        }

        $problem = $this->applyValidator->validate($order, '');
        if ($problem) {
            throw new OrderSyncException($problem);
        }

        $open = [ApplyState::WAITING, ApplyState::FAILED];
        if (!$this->resource->review($id, SyncResult::APPROVED, ApplyState::QUEUED, $user, $open)) {
            throw new OrderSyncException(__('This change cannot be approved'));
        }

        $this->publisher->publish($id);
    }
}
