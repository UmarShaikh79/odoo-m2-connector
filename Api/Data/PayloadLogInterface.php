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
 * Payload log record.
 *
 * @since 1.0.0
 */
interface PayloadLogInterface
{
    public const TABLE_NAME = 'magetips_odoo_payload_log';
    public const ENTITY_ID = 'entity_id';
    public const DIRECTION = 'direction';
    public const ENTITY_TYPE = 'entity_type';
    public const REFERENCE = 'reference';
    public const PAYLOAD = 'payload';
    public const CREATED_AT = 'created_at';

    public const EXPORT = 'export';
    public const IMPORT = 'import';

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
     * Get direction.
     *
     * @return string|null
     */
    public function getDirection(): ?string;

    /**
     * Set direction.
     *
     * @param string|null $direction
     * @return void
     */
    public function setDirection(?string $direction): void;

    /**
     * Get entity_type.
     *
     * @return string|null
     */
    public function getEntityType(): ?string;

    /**
     * Set entity_type.
     *
     * @param string|null $entityType
     * @return void
     */
    public function setEntityType(?string $entityType): void;

    /**
     * Get reference.
     *
     * @return string|null
     */
    public function getReference(): ?string;

    /**
     * Set reference.
     *
     * @param string|null $reference
     * @return void
     */
    public function setReference(?string $reference): void;

    /**
     * Get payload.
     *
     * @return string|null
     */
    public function getPayload(): ?string;

    /**
     * Set payload.
     *
     * @param string|null $payload
     * @return void
     */
    public function setPayload(?string $payload): void;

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
     * Get all values.
     *
     * @return array
     */
    public function toArray(): array;
}
