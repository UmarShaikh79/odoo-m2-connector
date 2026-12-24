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

use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;
use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Repository\Service\ChangeAdjustmentService;
use MageTips\Odoo\Repository\Service\GetAdjustmentService;
use MageTips\Odoo\Repository\Service\RegisterAdjustmentService;

/**
 * Queue of refunds and partial cancellations.
 *
 * @since 1.0.0
 */
class AdjustmentQueueRepository implements AdjustmentQueueRepositoryInterface
{
    /** @var \MageTips\Odoo\Repository\Service\RegisterAdjustmentService */
    private $registerService;

    /** @var \MageTips\Odoo\Repository\Service\GetAdjustmentService */
    private $getService;

    /** @var \MageTips\Odoo\Repository\Service\ChangeAdjustmentService */
    private $changeService;

    /**
     * @param RegisterAdjustmentService $registerService
     * @param GetAdjustmentService $getService
     * @param ChangeAdjustmentService $changeService
     */
    public function __construct(
        RegisterAdjustmentService $registerService,
        GetAdjustmentService $getService,
        ChangeAdjustmentService $changeService
    ) {
        $this->registerService = $registerService;
        $this->getService = $getService;
        $this->changeService = $changeService;
    }

    /**
     * @inheritdoc
     */
    public function register(AdjustmentInterface $adjustment): int
    {
        return $this->registerService->execute($adjustment);
    }

    /**
     * @inheritdoc
     */
    public function claim(int $id, int $staleMinutes): bool
    {
        return $this->changeService->claim($id, $staleMinutes);
    }

    /**
     * @inheritdoc
     */
    public function getById(int $id): AdjustmentInterface
    {
        return $this->getService->getById($id);
    }

    /**
     * @inheritdoc
     */
    public function finish(int $id, string $status, ?string $error = null, int $delaySeconds = 0): void
    {
        $this->changeService->finish($id, $status, $error, $delaySeconds);
    }

    /**
     * @inheritdoc
     */
    public function revive(int $id): bool
    {
        return $this->changeService->revive($id);
    }

    /**
     * @inheritdoc
     */
    public function getDeadIds(int $limit): array
    {
        return $this->getService->getDeadIds($limit);
    }

    /**
     * @inheritdoc
     */
    public function getDueIds(int $staleMinutes, int $limit): array
    {
        return $this->getService->getDueIds($staleMinutes, $limit);
    }
}
