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
 * One queued refund or partial cancellation.
 *
 * @api
 */
interface AdjustmentInterface
{
    public const ENTITY_ID = 'entity_id';
    public const TYPE = 'type';
    public const SOURCE_ID = 'source_id';
    public const ORDER_ID = 'order_id';
    public const REFERENCE = 'reference';
    public const STATE_KEY = 'state_key';
    public const RETURN_ITEMS = 'return_items';
    public const ATTEMPTS = 'attempts';
    public const STATUS = 'status';

    /**
     * Get the row ID.
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Set the row ID.
     *
     * @param int|null $entityId
     * @return void
     */
    public function setEntityId(?int $entityId): void;

    /**
     * Get the type.
     *
     * @return string|null
     */
    public function getType(): ?string;

    /**
     * Set the type.
     *
     * @param string|null $type
     * @return void
     */
    public function setType(?string $type): void;

    /**
     * Get the source ID.
     *
     * @return int|null
     */
    public function getSourceId(): ?int;

    /**
     * Set the source ID.
     *
     * @param int|null $sourceId
     * @return void
     */
    public function setSourceId(?int $sourceId): void;

    /**
     * Get the order ID.
     *
     * @return int|null
     */
    public function getOrderId(): ?int;

    /**
     * Set the order ID.
     *
     * @param int|null $orderId
     * @return void
     */
    public function setOrderId(?int $orderId): void;

    /**
     * Get the reference.
     *
     * @return string|null
     */
    public function getReference(): ?string;

    /**
     * Set the reference.
     *
     * @param string|null $reference
     * @return void
     */
    public function setReference(?string $reference): void;

    /**
     * Get the state key.
     *
     * @return string|null
     */
    public function getStateKey(): ?string;

    /**
     * Set the state key.
     *
     * @param string|null $stateKey
     * @return void
     */
    public function setStateKey(?string $stateKey): void;

    /**
     * Get the return items.
     *
     * @return string|null
     */
    public function getReturnItems(): ?string;

    /**
     * Set the return items.
     *
     * @param string|null $returnItems
     * @return void
     */
    public function setReturnItems(?string $returnItems): void;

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
}
