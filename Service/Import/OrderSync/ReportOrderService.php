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

use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Import\OrderSync\DetectSituationsService;
use MageTips\Odoo\Service\Import\OrderSync\PlanOrderUpdateService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config\Source\OdooSituation;
use MageTips\Odoo\System\Config\Source\SyncAction;
use MageTips\Odoo\System\OrderSyncConfig;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Records what the changes of one sale order mean, and what is to be written to the order.
 *
 * @since 1.0.0
 */
class ReportOrderService
{
    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\DetectSituationsService */
    private $detect;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\PlanOrderUpdateService */
    private $plan;

    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Service\Import\OrderSync\DetectSituationsService $detect
     * @param \MageTips\Odoo\Service\Import\OrderSync\PlanOrderUpdateService $plan
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \MageTips\Odoo\Service\Payload\StorePayloadService $storePayload
     * @param \MageTips\Odoo\Service\Message\MessageFormatter $formatter
     */
    public function __construct(
        OrderSyncConfig $config,
        DetectSituationsService $detect,
        PlanOrderUpdateService $plan,
        StatusChangeResource $resource,
        StorePayloadService $storePayload,
        MessageFormatter $formatter
    ) {
        $this->config = $config;
        $this->detect = $detect;
        $this->plan = $plan;
        $this->resource = $resource;
        $this->storePayload = $storePayload;
        $this->formatter = $formatter;
    }

    /**
     * Record every situation of the order that is not ignored by its rule.
     *
     * @param OrderInterface $order
     * @param OdooOrderSnapshot $snapshot
     * @return int Rows added or changed
     */
    public function execute(OrderInterface $order, OdooOrderSnapshot $snapshot): int
    {
        $recorded = 0;
        $situations = $this->detect->execute($order, $snapshot);
        // Unlike the other situations, a changed total can be put right again.
        if (!in_array(OdooSituation::LINES_CHANGED, $situations, true)) {
            $this->resource->remove((int)$order->getEntityId(), OdooSituation::LINES_CHANGED);
        }

        $leader = $this->plan->getStatusLeader($order, $situations);
        // A retry of an earlier stage must not write its older status afterwards.
        if ($leader !== '') {
            $this->resource->clearOtherTargets((int)$order->getEntityId(), $leader);
        }

        foreach ($situations as $situation) {
            $rule = $this->config->getRule($situation, (int)$order->getStoreId());
            if ($rule->getAction() === SyncAction::IGNORE) {
                continue;
            }

            $existing = $this->resource->fetchBySituation((int)$order->getEntityId(), $situation);
            if ($this->plan->isSettled($existing)) {
                continue;
            }

            // Only the latest stage sets the status; earlier ones still add their comment.
            $status = $situation === $leader ? (string)$rule->getStatus() : '';
            $decision = $this->plan->getDecision($situation, $order, $snapshot, $rule, $status);
            $row = [
                'order_id' => (int)$order->getEntityId(),
                'increment_id' => (string)$order->getIncrementId(),
                'odoo_order_id' => (int)$snapshot->getOdooOrderId(),
                'situation' => $situation,
                'result' => $decision->getResult(),
                'reason' => $this->formatter->encode($decision->getReason()),
                'magento_status' => (string)$order->getStatus(),
                'mapped_status' => (string)$rule->getStatus(),
                'target_status' => $status,
                'apply_state' => $this->plan->getApplyState($existing, $rule, $decision, $status),
            ];
            if ($this->resource->record($row)) {
                $recorded++;
            }
        }

        if ($recorded) {
            $this->storePayload->execute(
                'import',
                'order_status',
                (string)$order->getIncrementId(),
                'sale.order',
                $snapshot->__toArray()
            );
        }

        return $recorded;
    }
}
