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

namespace MageTips\Odoo\Repository\Service;

use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Model\ResourceModel\AdjustmentQueueResource;

/**
 * Adds a refund or partial cancellation to the queue.
 *
 * @since 1.0.0
 */
class RegisterAdjustmentService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\AdjustmentQueueResource */
    private $resource;

    /**
     * @param AdjustmentQueueResource $resource
     */
    public function __construct(
        AdjustmentQueueResource $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Add or renew a row.
     *
     * @param AdjustmentInterface $adjustment
     * @return int Row ID, or 0 when this state is already queued
     */
    public function execute(AdjustmentInterface $adjustment): int
    {
        $type = (string)$adjustment->getType();
        $sourceId = (int)$adjustment->getSourceId();
        if ($this->isQueued($type, $sourceId, (string)$adjustment->getStateKey())) {
            return 0;
        }

        $this->resource->upsert([
            AdjustmentInterface::TYPE => $type,
            AdjustmentInterface::SOURCE_ID => $sourceId,
            AdjustmentInterface::ORDER_ID => $adjustment->getOrderId(),
            AdjustmentInterface::REFERENCE => $adjustment->getReference(),
            AdjustmentInterface::STATE_KEY => $adjustment->getStateKey(),
            AdjustmentInterface::RETURN_ITEMS => $adjustment->getReturnItems(),
        ]);
        $row = $this->resource->fetchBySource($type, $sourceId);

        return (int)$row[AdjustmentInterface::ENTITY_ID];
    }

    /**
     * Was this state registered before?
     *
     * @param string $type
     * @param int $sourceId
     * @param string $stateKey
     * @return bool
     */
    private function isQueued(string $type, int $sourceId, string $stateKey): bool
    {
        $row = $this->resource->fetchBySource($type, $sourceId);
        if (!$row) {
            return false;
        }

        return $row[AdjustmentInterface::STATE_KEY] === $stateKey;
    }
}
