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

use MageTips\Odoo\Model\ResourceModel\ProductQueueResource;

/**
 * Changes the state of a queued product.
 *
 * @since 1.0.0
 */
class ChangeProductQueueService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\ProductQueueResource */
    private $resource;

    /**
     * @param ProductQueueResource $resource
     */
    public function __construct(
        ProductQueueResource $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Add a product or make its row due again.
     *
     * @param int $productId
     * @param string $sku
     * @return void
     */
    public function register(int $productId, string $sku): void
    {
        $this->resource->upsert($productId, $sku);
    }

    /**
     * Take a due product for processing.
     *
     * @param int $productId
     * @param int $staleMinutes
     * @return bool
     */
    public function claim(int $productId, int $staleMinutes): bool
    {
        return $this->resource->claim($productId, $staleMinutes);
    }

    /**
     * Record the result of a claimed product.
     *
     * @param int $productId
     * @param string $status
     * @param string|null $error
     * @param int $delaySeconds
     * @return void
     */
    public function finish(int $productId, string $status, ?string $error = null, int $delaySeconds = 0): void
    {
        $nextAttempt = $delaySeconds ? gmdate('Y-m-d H:i:s', time() + $delaySeconds) : null;
        $this->resource->updateProcessing($productId, [
            'status' => $status,
            'last_error' => $error,
            'next_attempt_at' => $nextAttempt,
        ]);
    }

    /**
     * Keep the Odoo template of a configurable product.
     *
     * @param int $productId
     * @param int $templateId
     * @return void
     */
    public function saveOdooTemplateId(int $productId, int $templateId): void
    {
        $this->resource->saveOdooTemplateId($productId, $templateId);
    }
}
