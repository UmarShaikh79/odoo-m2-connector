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

namespace MageTips\Odoo\Service\Export\Product;

use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Queue\Publisher\ProductExportPublisher;

/**
 * Publishes due retries and products whose message was lost.
 *
 * @since 1.0.0
 */
class RequeueProductsService
{
    private const STALE_MINUTES = 30;
    private const LIMIT = 500;

    /** @var ProductQueueRepositoryInterface */
    private $repository;

    /** @var ProductExportPublisher */
    private $publisher;

    /**
     * @param ProductQueueRepositoryInterface $repository
     * @param ProductExportPublisher $publisher
     */
    public function __construct(
        ProductQueueRepositoryInterface $repository,
        ProductExportPublisher $publisher
    ) {
        $this->repository = $repository;
        $this->publisher = $publisher;
    }

    /**
     * Publish them.
     *
     * @return int Number published
     */
    public function execute(): int
    {
        $ids = $this->repository->getDueIds(self::STALE_MINUTES, self::LIMIT);
        foreach ($ids as $productId) {
            $this->publisher->publish($productId);
        }

        return count($ids);
    }
}
