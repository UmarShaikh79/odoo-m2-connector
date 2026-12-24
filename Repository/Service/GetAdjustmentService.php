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
use MageTips\Odoo\Repository\Mapper\AdjustmentMapper;

/**
 * Reads queued refunds and partial cancellations.
 *
 * @since 1.0.0
 */
class GetAdjustmentService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\AdjustmentQueueResource */
    private $resource;

    /** @var \MageTips\Odoo\Repository\Mapper\AdjustmentMapper */
    private $mapper;

    /**
     * @param AdjustmentQueueResource $resource
     * @param AdjustmentMapper $mapper
     */
    public function __construct(
        AdjustmentQueueResource $resource,
        AdjustmentMapper $mapper
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Get one row.
     *
     * @param int $id
     * @return AdjustmentInterface
     */
    public function getById(int $id): AdjustmentInterface
    {
        $row = $this->resource->fetchById($id);

        return $this->mapper->map($row);
    }

    /**
     * Get the IDs of failed rows.
     *
     * @param int $limit
     * @return int[]
     */
    public function getDeadIds(int $limit): array
    {
        return $this->resource->fetchDeadIds($limit);
    }

    /**
     * Get the IDs of rows that are due again.
     *
     * @param int $staleMinutes
     * @param int $limit
     * @return int[]
     */
    public function getDueIds(int $staleMinutes, int $limit): array
    {
        return $this->resource->fetchDueIds($staleMinutes, $limit);
    }
}
