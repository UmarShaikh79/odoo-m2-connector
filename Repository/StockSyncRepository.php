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

use MageTips\Odoo\Api\StockSyncRepositoryInterface;
use MageTips\Odoo\Model\ResourceModel\StockSyncResource;

/**
 * Stores the sent stock quantities.
 *
 * @since 1.0.0
 */
class StockSyncRepository implements StockSyncRepositoryInterface
{
    /** @var StockSyncResource */
    private $resource;

    /**
     * @param StockSyncResource $resource
     */
    public function __construct(
        StockSyncResource $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function getChanged(string $sourceCode, string $location, int $limit): array
    {
        return $this->resource->fetchChanged($sourceCode, $location, $limit);
    }

    /**
     * @inheritdoc
     */
    public function save(string $sku, float $quantity, string $location, ?string $error = null): void
    {
        $this->resource->upsert([
            'sku' => $sku,
            'quantity' => $quantity,
            'location' => $location,
            'last_error' => $error,
        ]);
    }

    /**
     * @inheritdoc
     */
    public function clear(): void
    {
        $this->resource->deleteAll();
    }
}
