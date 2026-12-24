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

namespace MageTips\Odoo\Api;

use MageTips\Odoo\Api\Data\AdjustmentInterface;

/**
 * Stores the changes to exported orders that still have to reach Odoo: credit memos and partial cancellations.
 *
 * @since 1.0.0
 */
interface AdjustmentQueueRepositoryInterface
{
    public const CREDITMEMO = 'creditmemo';
    public const CANCEL_ITEMS = 'cancel_items';

    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const RETRY = 'retry';
    public const SUCCESS = 'success';
    public const DEAD = 'dead';

    /**
     * Add a change, or set it back to pending if it is different from last time.
     *
     * @param AdjustmentInterface $adjustment
     * @return int Row ID, or 0 if this state of the change is already known
     */
    public function register(AdjustmentInterface $adjustment): int;

    /**
     * Take a row for processing.
     *
     * @param int $id
     * @param int $staleMinutes After this time a "processing" row counts as abandoned
     * @return bool False if it is not due or another consumer has it
     */
    public function claim(int $id, int $staleMinutes): bool;

    /**
     * Get one row.
     *
     * @param int $id
     * @return AdjustmentInterface
     */
    public function getById(int $id): AdjustmentInterface;

    /**
     * Save the result of an attempt. Ignored if the change happened again meanwhile.
     *
     * @param int $id
     * @param string $status
     * @param string|null $error
     * @param int $delaySeconds Seconds until the retry, for status "retry"
     * @return void
     */
    public function finish(int $id, string $status, ?string $error = null, int $delaySeconds = 0): void;

    /**
     * Set a dead row back to pending.
     *
     * @param int $id
     * @return bool False if it is not dead
     */
    public function revive(int $id): bool;

    /**
     * Get dead rows.
     *
     * @param int $limit
     * @return int[]
     */
    public function getDeadIds(int $limit): array;

    /**
     * Get the rows that should be published again.
     *
     * @param int $staleMinutes
     * @param int $limit
     * @return int[]
     */
    public function getDueIds(int $staleMinutes, int $limit): array;
}
