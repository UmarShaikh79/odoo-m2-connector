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

namespace MageTips\Odoo\Api\Data;

/**
 * One queued product.
 *
 * @api
 */
interface ProductQueueInterface
{
    public const PRODUCT_ID = 'product_id';
    public const SKU = 'sku';
    public const STATUS = 'status';
    public const ATTEMPTS = 'attempts';
    public const ODOO_TEMPLATE_ID = 'odoo_template_id';

    /**
     * Get the product ID.
     *
     * @return int|null
     */
    public function getProductId(): ?int;

    /**
     * Set the product ID.
     *
     * @param int|null $productId
     * @return void
     */
    public function setProductId(?int $productId): void;

    /**
     * Get the sku.
     *
     * @return string|null
     */
    public function getSku(): ?string;

    /**
     * Set the sku.
     *
     * @param string|null $sku
     * @return void
     */
    public function setSku(?string $sku): void;

    /**
     * Get the status.
     *
     * @return string|null
     */
    public function getStatus(): ?string;

    /**
     * Set the status.
     *
     * @param string|null $status
     * @return void
     */
    public function setStatus(?string $status): void;

    /**
     * Get the attempts.
     *
     * @return int|null
     */
    public function getAttempts(): ?int;

    /**
     * Set the attempts.
     *
     * @param int|null $attempts
     * @return void
     */
    public function setAttempts(?int $attempts): void;

    /**
     * Get the Odoo template ID of a configurable product.
     *
     * @return int|null
     */
    public function getOdooTemplateId(): ?int;

    /**
     * Set the Odoo template ID.
     *
     * @param int|null $odooTemplateId
     * @return void
     */
    public function setOdooTemplateId(?int $odooTemplateId): void;
}
