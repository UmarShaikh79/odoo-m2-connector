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

namespace MageTips\Odoo\Repository;

use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Data\ProductQueue;
use MageTips\Odoo\Model\ResourceModel\ProductQueueResource;

/**
 * Stores the export queue of products.
 *
 * @since 1.0.0
 */
class ProductQueueRepository implements ProductQueueRepositoryInterface
{
    /** @var \MageTips\Odoo\Model\ResourceModel\ProductQueueResource */
    private $resource;

    /**
     * @param \MageTips\Odoo\Model\ResourceModel\ProductQueueResource $resource
     */
    public function __construct(
        ProductQueueResource $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function register(int $productId, string $sku): void
    {
        $this->resource->upsert($productId, $sku);
    }

    /**
     * @inheritdoc
     */
    public function claim(int $productId, int $staleMinutes): bool
    {
        return $this->resource->claim($productId, $staleMinutes);
    }

    /**
     * @inheritdoc
     */
    public function getByProductId(int $productId): ProductQueue
    {
        $record = new ProductQueue($this->resource->fetchByProductId($productId));

        return $record;
    }

    /**
     * @inheritdoc
     */
    public function finish(int $productId, string $status, ?string $error = null, int $delaySeconds = 0): void
    {
        $nextAttempt = $delaySeconds ? gmdate('Y-m-d H:i:s', time() + $delaySeconds) : null;
        $this->resource->updateProcessing($productId, [
            'status' => $status,
            'last_error' => $error,
            'next_attempt_at' => $nextAttempt,
        ]);
    }

    /**
     * @inheritdoc
     */
    public function getDueIds(int $staleMinutes, int $limit): array
    {
        return $this->resource->fetchDueIds($staleMinutes, $limit);
    }
}
