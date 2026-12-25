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

use MageTips\Odoo\Api\Data\ProductQueueInterface;

/**
 * The export queue of products (outbox).
 *
 * @api
 * @since 1.0.0
 */
interface ProductQueueRepositoryInterface
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const RETRY = 'retry';
    public const SUCCESS = 'success';
    public const DEAD = 'dead';

    /**
     * Add a product, or set it back to pending if it changed again.
     *
     * @param int $productId
     * @param string $sku
     * @return void
     */
    public function register(int $productId, string $sku): void;

    /**
     * Take a product for processing.
     *
     * @param int $productId
     * @param int $staleMinutes After this time a "processing" row counts as abandoned
     * @return bool False if it is not due or another consumer has it
     */
    public function claim(int $productId, int $staleMinutes): bool;

    /**
     * Get one row.
     *
     * @param int $productId
     * @return ProductQueueInterface
     */
    public function getByProductId(int $productId): ProductQueueInterface;

    /**
     * Save the result of an attempt. Ignored if the product changed again meanwhile.
     *
     * @param int $productId
     * @param string $status
     * @param string|null $error
     * @param int $delaySeconds Seconds until the retry, for status "retry"
     * @return void
     */
    public function finish(int $productId, string $status, ?string $error = null, int $delaySeconds = 0): void;

    /**
     * Get the products that should be published again.
     *
     * @param int $staleMinutes
     * @param int $limit
     * @return int[]
     */
    public function getDueIds(int $staleMinutes, int $limit): array;

    /**
     * Keep the Odoo template of a configurable product.
     *
     * @param int $productId
     * @param int $templateId
     * @return void
     */
    public function saveOdooTemplateId(int $productId, int $templateId): void;
}
