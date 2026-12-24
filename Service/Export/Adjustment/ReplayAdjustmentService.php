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

namespace MageTips\Odoo\Service\Export\Adjustment;

use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;
use MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher;

/**
 * Puts dead rows of the refund log back in the queue.
 *
 * @since 1.0.0
 */
class ReplayAdjustmentService
{
    private const LIMIT = 1000;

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
     * Replay the selection of the grid. Rows that are not dead are skipped.
     *
     * @param mixed $selected IDs, when rows were ticked
     * @param mixed $excluded IDs or "false", when all rows were selected
     * @return int Number of rows queued
     */
    public function execute(mixed $selected, mixed $excluded): int
    {
        $ids = $this->getIds($selected, $excluded);

        $queued = 0;
        foreach ($ids as $id) {
            if (!$this->repository->revive((int)$id)) {
                continue;
            }

            $this->publisher->publish((int)$id);
            $queued++;
        }

        return $queued;
    }

    /**
     * The grid sends the picked rows, or the unpicked ones after "select all".
     *
     * @param mixed $selected
     * @param mixed $excluded
     * @return array
     */
    private function getIds(mixed $selected, mixed $excluded): array
    {
        if (!empty($selected)) {
            return (array)$selected;
        }

        if ($excluded === null) {
            return [];
        }

        $skipped = array_map('intval', (array)$excluded);

        return array_diff($this->repository->getDeadIds(self::LIMIT), $skipped);
    }
}
