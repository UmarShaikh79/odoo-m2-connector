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

use MageTips\Odoo\Model\ResourceModel\AdjustmentQueueResource;

/**
 * Changes the state of a queued refund or partial cancellation.
 *
 * @since 1.0.0
 */
class ChangeAdjustmentService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\AdjustmentQueueResource */
    private $resource;

    /**
     * @param AdjustmentQueueResource $resource
     */
    public function __construct(
        AdjustmentQueueResource $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Take a due row for processing.
     *
     * @param int $id
     * @param int $staleMinutes
     * @return bool
     */
    public function claim(int $id, int $staleMinutes): bool
    {
        return $this->resource->claim($id, $staleMinutes);
    }

    /**
     * Record the result of a claimed row.
     *
     * @param int $id
     * @param string $status
     * @param string|null $error
     * @param int $delaySeconds
     * @return void
     */
    public function finish(int $id, string $status, ?string $error = null, int $delaySeconds = 0): void
    {
        $nextAttempt = $delaySeconds ? gmdate('Y-m-d H:i:s', time() + $delaySeconds) : null;
        $this->resource->updateProcessing($id, [
            'status' => $status,
            'last_error' => $error,
            'next_attempt_at' => $nextAttempt,
        ]);
    }

    /**
     * Make a failed row due again.
     *
     * @param int $id
     * @return bool
     */
    public function revive(int $id): bool
    {
        return $this->resource->revive($id);
    }
}
