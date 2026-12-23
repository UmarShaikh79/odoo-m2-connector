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

use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Model\ResourceModel\MessageLogResource;

/**
 * Changes an order log row with single queries.
 *
 * @since 1.0.0
 */
class ChangeMessageLogService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\MessageLogResource */
    private $resource;

    /**
     * @param MessageLogResource $resource
     */
    public function __construct(MessageLogResource $resource)
    {
        $this->resource = $resource;
    }

    /**
     * Add a new pending order, unless it is already there.
     *
     * @param int $orderId
     * @param string $incrementId
     * @return bool False if already there
     */
    public function add(int $orderId, string $incrementId): bool
    {
        return $this->resource->insertOrder($orderId, $incrementId, MessageLogInterface::PENDING);
    }

    /**
     * Take an order for processing.
     *
     * @param int $orderId
     * @param int $staleMinutes
     * @return bool False if unknown, done, not due or taken
     */
    public function claim(int $orderId, int $staleMinutes): bool
    {
        return $this->resource->claim($orderId, $staleMinutes);
    }

    /**
     * Remember that the order was cancelled in Magento.
     *
     * @param int $orderId
     * @return bool False if unknown or already requested
     */
    public function requestCancel(int $orderId): bool
    {
        return $this->resource->requestCancel($orderId);
    }

    /**
     * Record a successful export.
     *
     * @param int $orderId
     * @param int $odooOrderId
     * @param int $attempts
     * @param string|null $warning
     * @return void
     */
    public function markSuccess(int $orderId, int $odooOrderId, int $attempts, ?string $warning): void
    {
        $this->resource->markSuccess($orderId, $odooOrderId, $attempts, $warning);
    }

    /**
     * Change only the given columns, so that nothing written meanwhile is overwritten.
     *
     * @param int $orderId
     * @param array $values
     * @return void
     */
    public function updateByOrderId(int $orderId, array $values): void
    {
        $this->resource->updateByOrderId($orderId, $values);
    }

    /**
     * Restart the waiting time of an order that was just published again.
     *
     * @param int $orderId
     * @param int $staleMinutes
     * @return void
     */
    public function markQueued(int $orderId, int $staleMinutes): void
    {
        $this->resource->markQueued($orderId, $staleMinutes);
    }
}
