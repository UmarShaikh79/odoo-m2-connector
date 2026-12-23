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
 * Order log record.
 *
 * @since 1.0.0
 */
interface MessageLogInterface
{
    public const TABLE_NAME = 'magetips_odoo_message_log';
    public const ENTITY_ID = 'entity_id';
    public const ORDER_ID = 'order_id';
    public const INCREMENT_ID = 'increment_id';
    public const STATUS = 'status';
    public const ATTEMPTS = 'attempts';
    public const CANCEL_REQUESTED = 'cancel_requested';
    public const ODOO_ORDER_ID = 'odoo_order_id';
    public const LAST_ERROR = 'last_error';
    public const NEXT_ATTEMPT_AT = 'next_attempt_at';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';

    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const RETRY = 'retry';
    public const SUCCESS = 'success';
    public const CANCELLED = 'cancelled';
    public const DEAD = 'dead';

    /**
     * Get entity_id.
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Set entity_id.
     *
     * @param int|null $entityId
     * @return void
     */
    public function setEntityId(?int $entityId): void;

    /**
     * Get order_id.
     *
     * @return int|null
     */
    public function getOrderId(): ?int;

    /**
     * Set order_id.
     *
     * @param int|null $orderId
     * @return void
     */
    public function setOrderId(?int $orderId): void;

    /**
     * Get increment_id.
     *
     * @return string|null
     */
    public function getIncrementId(): ?string;

    /**
     * Set increment_id.
     *
     * @param string|null $incrementId
     * @return void
     */
    public function setIncrementId(?string $incrementId): void;

    /**
     * Get status.
     *
     * @return string|null
     */
    public function getStatus(): ?string;

    /**
     * Set status.
     *
     * @param string|null $status
     * @return void
     */
    public function setStatus(?string $status): void;

    /**
     * Get attempts.
     *
     * @return int|null
     */
    public function getAttempts(): ?int;

    /**
     * Set attempts.
     *
     * @param int|null $attempts
     * @return void
     */
    public function setAttempts(?int $attempts): void;

    /**
     * Get cancel_requested.
     *
     * @return int|null
     */
    public function getCancelRequested(): ?int;

    /**
     * Set cancel_requested.
     *
     * @param int|null $cancelRequested
     * @return void
     */
    public function setCancelRequested(?int $cancelRequested): void;

    /**
     * Get odoo_order_id.
     *
     * @return int|null
     */
    public function getOdooOrderId(): ?int;

    /**
     * Set odoo_order_id.
     *
     * @param int|null $odooOrderId
     * @return void
     */
    public function setOdooOrderId(?int $odooOrderId): void;

    /**
     * Get last_error.
     *
     * @return string|null
     */
    public function getLastError(): ?string;

    /**
     * Set last_error.
     *
     * @param string|null $lastError
     * @return void
     */
    public function setLastError(?string $lastError): void;

    /**
     * Get next_attempt_at.
     *
     * @return string|null
     */
    public function getNextAttemptAt(): ?string;

    /**
     * Set next_attempt_at.
     *
     * @param string|null $nextAttemptAt
     * @return void
     */
    public function setNextAttemptAt(?string $nextAttemptAt): void;

    /**
     * Get created_at.
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Set created_at.
     *
     * @param string|null $createdAt
     * @return void
     */
    public function setCreatedAt(?string $createdAt): void;

    /**
     * Get updated_at.
     *
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * Set updated_at.
     *
     * @param string|null $updatedAt
     * @return void
     */
    public function setUpdatedAt(?string $updatedAt): void;

    /**
     * Get all values.
     *
     * @return array
     */
    public function toArray(): array;
}
