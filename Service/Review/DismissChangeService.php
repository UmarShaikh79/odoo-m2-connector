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

namespace MageTips\Odoo\Service\Review;

use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\System\Config\Source\SyncResult;

/**
 * Closes a held change without touching the order.
 *
 * @since 1.0.0
 */
class DismissChangeService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /**
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     */
    public function __construct(
        StatusChangeResource $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Mark the held change as dismissed.
     *
     * @param int $id
     * @param string $user
     * @return void
     * @throws OrderSyncException If the change is not held
     */
    public function execute(int $id, string $user): void
    {
        if (!$this->resource->review($id, SyncResult::DISMISSED, null, $user)) {
            throw new OrderSyncException(__('Only a held change can be dismissed'));
        }
    }
}
