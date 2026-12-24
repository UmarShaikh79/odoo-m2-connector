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

use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;
use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher;

/**
 * Records a change to an order and publishes it.
 *
 * @since 1.0.0
 */
class QueueAdjustmentService
{
    /** @var \MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher */
    private $publisher;

    /**
     * @param AdjustmentQueueRepositoryInterface $repository
     * @param AdjustmentExportPublisher $publisher
     */
    public function __construct(
        AdjustmentQueueRepositoryInterface $repository,
        AdjustmentExportPublisher $publisher
    ) {
        $this->repository = $repository;
        $this->publisher = $publisher;
    }

    /**
     * Queue the change, unless it is already known.
     *
     * @param AdjustmentInterface $adjustment
     * @return void
     */
    public function execute(AdjustmentInterface $adjustment): void
    {
        $id = $this->repository->register($adjustment);
        if (!$id) {
            return;
        }

        $this->publisher->publish($id);
    }
}
