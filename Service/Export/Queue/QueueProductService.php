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

namespace MageTips\Odoo\Service\Export\Queue;

use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Queue\Publisher\ProductExportPublisher;

/**
 * Puts a product into the queue.
 *
 * @since 1.0.0
 */
class QueueProductService
{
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
     * Record the product and publish it. If publishing fails, the cron publishes it later.
     *
     * @param int $productId
     * @param string $sku
     * @return void
     */
    public function execute(int $productId, string $sku): void
    {
        $this->repository->register($productId, $sku);
        $this->publisher->publish($productId);
    }
}
