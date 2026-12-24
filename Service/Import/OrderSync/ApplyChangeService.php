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
use MageTips\Odoo\Service\Import\OrderSync\WriteOrderUpdateService;
use MageTips\Odoo\System\Config\Source\ApplyState;
use MageTips\Odoo\System\Config\Source\SyncAction;
use MageTips\Odoo\System\Config\Source\SyncResult;
use MageTips\Odoo\System\OrderSyncConfig;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;
use Psr\Log\LoggerInterface;

/**
 * Writes one queued change, after checking again that it still may be written.
 *
 * @since 1.0.0
 */
class ApplyChangeService
{
    private const MAX_ATTEMPTS = 3;

    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\LoadOrderService */
    private $loadOrder;

    /** @var \MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator */
    private $applyValidator;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\WriteOrderUpdateService */
    private $writeUpdate;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\HoldChangeService */
    private $holdChange;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \MageTips\Odoo\Service\Import\OrderSync\LoadOrderService $loadOrder
     * @param \MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator $applyValidator
     * @param \MageTips\Odoo\Service\Import\OrderSync\WriteOrderUpdateService $writeUpdate
     * @param \MageTips\Odoo\Service\Import\OrderSync\HoldChangeService $holdChange
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        OrderSyncConfig $config,
        StatusChangeResource $resource,
        LoadOrderService $loadOrder,
        ApplyChangeValidator $applyValidator,
        WriteOrderUpdateService $writeUpdate,
        HoldChangeService $holdChange,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->loadOrder = $loadOrder;
        $this->applyValidator = $applyValidator;
        $this->writeUpdate = $writeUpdate;
        $this->holdChange = $holdChange;
        $this->logger = $logger;
    }

    /**
     * Write the change of one row.
     *
     * @param int $id
     * @return void
     */
    public function execute(int $id): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        // Taken by another consumer, or no longer queued.
        if (!$this->resource->claim($id)) {
            return;
        }

        $row = $this->resource->fetchById($id);
        try {
            $this->apply($id, $row);
        } catch (\Throwable $e) {
            $this->logger->error('order update failed', ['order' => $row['increment_id'], 'exception' => $e]);
            $this->fail($id, (int)$row['attempts'], $e);
        }
    }

    /**
     * Check and write.
     *
     * @param int $id
     * @param array $row
     * @return void
     */
    private function apply(int $id, array $row): void
    {
        // Saved before, and then queued again.
        if (!empty($row['applied_at'])) {
            $this->resource->updateById($id, ['apply_state' => ApplyState::DONE]);
            return;
        }

        // A consumer that keeps dying on this row never reaches the failure below.
        if ((int)$row['attempts'] > self::MAX_ATTEMPTS) {
            $reason = __('The order could not be updated: %1', __('it stopped every time'));
            $this->holdChange->execute($id, ApplyState::FAILED, $reason);
            return;
        }

        $order = $this->loadOrder->execute((int)$row['order_id']);
        $rule = $this->config->getRule((string)$row['situation'], (int)$order->getStoreId());
        $approvedBy = $row['result'] === SyncResult::APPROVED ? (string)$row['reviewed_by'] : '';
        // The rule was changed after the change was queued.
        if ($rule->getAction() !== SyncAction::UPDATE) {
            $this->drop($id, $approvedBy);
            return;
        }

        $status = (string)$row['target_status'];
        // An approved change still adds its comment when the status does not fit the order.
        if ($approvedBy !== '' && $this->applyValidator->validate($order, $status)) {
            $status = '';
        }

        $problem = $this->applyValidator->validate($order, $status);
        if ($problem) {
            $this->holdChange->execute($id, ApplyState::WAITING, $problem);
            return;
        }

        $this->writeUpdate->execute($order, (string)$row['situation'], $status, $rule, $approvedBy);
        $this->resource->updateById($id, [
            'apply_state' => ApplyState::DONE,
            'applied_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ]);
    }

    /**
     * Stop writing a change whose rule no longer asks for it.
     *
     * @param int $id
     * @param string $approvedBy
     * @return void
     */
    private function drop(int $id, string $approvedBy): void
    {
        $values = ['apply_state' => null];
        // An approval that writes nothing leaves the change open.
        if ($approvedBy !== '') {
            $values += ['result' => SyncResult::HOLD, 'reviewed_by' => null, 'reviewed_at' => null];
        }

        $this->resource->updateById($id, $values);
    }

    /**
     * Try again later, or give up and leave it to a person.
     *
     * @param int $id
     * @param int $attempts
     * @param \Throwable $error
     * @return void
     */
    private function fail(int $id, int $attempts, \Throwable $error): void
    {
        if ($attempts < self::MAX_ATTEMPTS) {
            $this->resource->updateById($id, ['apply_state' => ApplyState::QUEUED]);
            return;
        }

        $reason = __('The order could not be updated: %1', $error->getMessage());
        $this->holdChange->execute($id, ApplyState::FAILED, $reason);
    }
}
