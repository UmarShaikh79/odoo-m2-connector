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

use MageTips\Odoo\Api\Data\ProductQueueInterface;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Repository\Service\ChangeProductQueueService;
use MageTips\Odoo\Repository\Service\GetProductQueueService;

/**
 * Queue of products to export.
 *
 * @since 1.0.0
 */
class ProductQueueRepository implements ProductQueueRepositoryInterface
{
    /** @var \MageTips\Odoo\Repository\Service\GetProductQueueService */
    private $getService;

    /** @var \MageTips\Odoo\Repository\Service\ChangeProductQueueService */
    private $changeService;

    /**
     * @param GetProductQueueService $getService
     * @param ChangeProductQueueService $changeService
     */
    public function __construct(
        GetProductQueueService $getService,
        ChangeProductQueueService $changeService
    ) {
        $this->getService = $getService;
        $this->changeService = $changeService;
    }

    /**
     * @inheritdoc
     */
    public function register(int $productId, string $sku): void
    {
        $this->changeService->register($productId, $sku);
    }

    /**
     * @inheritdoc
     */
    public function claim(int $productId, int $staleMinutes): bool
    {
        return $this->changeService->claim($productId, $staleMinutes);
    }

    /**
     * @inheritdoc
     */
    public function getByProductId(int $productId): ProductQueueInterface
    {
        return $this->getService->getByProductId($productId);
    }

    /**
     * @inheritdoc
     */
    public function finish(int $productId, string $status, ?string $error = null, int $delaySeconds = 0): void
    {
        $this->changeService->finish($productId, $status, $error, $delaySeconds);
    }

    /**
     * @inheritdoc
     */
    public function getDueIds(int $staleMinutes, int $limit): array
    {
        return $this->getService->getDueIds($staleMinutes, $limit);
    }

    /**
     * @inheritdoc
     */
    public function saveOdooTemplateId(int $productId, int $templateId): void
    {
        $this->changeService->saveOdooTemplateId($productId, $templateId);
    }
}
