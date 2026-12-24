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
 * Import log record.
 *
 * @since 1.0.0
 */
interface InboundLogInterface
{
    public const TABLE_NAME = 'magetips_odoo_inbound_log';
    public const ENTITY_ID = 'entity_id';
    public const KIND = 'kind';
    public const REF = 'ref';
    public const STATUS = 'status';
    public const ODOO_WRITE_DATE = 'odoo_write_date';
    public const ATTEMPTS = 'attempts';
    public const SHIPMENT_ID = 'shipment_id';
    public const MESSAGE = 'message';
    public const PAYLOAD = 'payload';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';

    public const APPLIED = 'applied';
    public const SKIPPED = 'skipped';
    public const FAILED = 'failed';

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
     * Get kind.
     *
     * @return string|null
     */
    public function getKind(): ?string;

    /**
     * Set kind.
     *
     * @param string|null $kind
     * @return void
     */
    public function setKind(?string $kind): void;

    /**
     * Get ref.
     *
     * @return string|null
     */
    public function getRef(): ?string;

    /**
     * Set ref.
     *
     * @param string|null $ref
     * @return void
     */
    public function setRef(?string $ref): void;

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
     * Get odoo_write_date.
     *
     * @return string|null
     */
    public function getOdooWriteDate(): ?string;

    /**
     * Set odoo_write_date.
     *
     * @param string|null $odooWriteDate
     * @return void
     */
    public function setOdooWriteDate(?string $odooWriteDate): void;

    /**
     * Get the Magento shipment made from an Odoo delivery.
     *
     * @return int|null
     */
    public function getShipmentId(): ?int;

    /**
     * Set the Magento shipment made from an Odoo delivery.
     *
     * @param int|null $shipmentId
     * @return void
     */
    public function setShipmentId(?int $shipmentId): void;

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
     * Get message.
     *
     * @return string|null
     */
    public function getMessage(): ?string;

    /**
     * Set message.
     *
     * @param string|null $message
     * @return void
     */
    public function setMessage(?string $message): void;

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
