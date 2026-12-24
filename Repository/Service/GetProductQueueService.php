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

use MageTips\Odoo\Api\Data\ProductQueueInterface;
use MageTips\Odoo\Model\ResourceModel\ProductQueueResource;
use MageTips\Odoo\Repository\Mapper\ProductQueueMapper;

/**
 * Reads queued products.
 *
 * @since 1.0.0
 */
class GetProductQueueService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\ProductQueueResource */
    private $resource;

    /** @var \MageTips\Odoo\Repository\Mapper\ProductQueueMapper */
    private $mapper;

    /**
     * @param ProductQueueResource $resource
     * @param ProductQueueMapper $mapper
     */
    public function __construct(
        ProductQueueResource $resource,
        ProductQueueMapper $mapper
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Get the row of a product.
     *
     * @param int $productId
     * @return ProductQueueInterface
     */
    public function getByProductId(int $productId): ProductQueueInterface
    {
        $row = $this->resource->fetchByProductId($productId);

        return $this->mapper->map((array)$row);
    }

    /**
     * Get the IDs of products that are due again.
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
