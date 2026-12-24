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

namespace MageTips\Odoo\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use MageTips\Odoo\Api\Data\InboundLogInterface;

/**
 * Import log record.
 *
 * @since 1.0.0
 */
class InboundLog extends AbstractSimpleObject implements InboundLogInterface
{
    /**
     * @inheritdoc
     */
    public function getEntityId(): ?int
    {
        $value = $this->_get(self::ENTITY_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setEntityId(?int $entityId): void
    {
        $this->setData(self::ENTITY_ID, $entityId);
    }

    /**
     * @inheritdoc
     */
    public function getKind(): ?string
    {
        $value = $this->_get(self::KIND);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setKind(?string $kind): void
    {
        $this->setData(self::KIND, $kind);
    }

    /**
     * @inheritdoc
     */
    public function getRef(): ?string
    {
        $value = $this->_get(self::REF);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setRef(?string $ref): void
    {
        $this->setData(self::REF, $ref);
    }

    /**
     * @inheritdoc
     */
    public function getStatus(): ?string
    {
        $value = $this->_get(self::STATUS);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setStatus(?string $status): void
    {
        $this->setData(self::STATUS, $status);
    }

    /**
     * @inheritdoc
     */
    public function getOdooWriteDate(): ?string
    {
        $value = $this->_get(self::ODOO_WRITE_DATE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setOdooWriteDate(?string $odooWriteDate): void
    {
        $this->setData(self::ODOO_WRITE_DATE, $odooWriteDate);
    }

    /**
     * @inheritdoc
     */
    public function getShipmentId(): ?int
    {
        $value = $this->_get(self::SHIPMENT_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setShipmentId(?int $shipmentId): void
    {
        $this->setData(self::SHIPMENT_ID, $shipmentId);
    }

    /**
     * @inheritdoc
     */
    public function getAttempts(): ?int
    {
        $value = $this->_get(self::ATTEMPTS);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setAttempts(?int $attempts): void
    {
        $this->setData(self::ATTEMPTS, $attempts);
    }

    /**
     * @inheritdoc
     */
    public function getMessage(): ?string
    {
        $value = $this->_get(self::MESSAGE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setMessage(?string $message): void
    {
        $this->setData(self::MESSAGE, $message);
    }

    /**
     * @inheritdoc
     */
    public function getPayload(): ?string
    {
        $value = $this->_get(self::PAYLOAD);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setPayload(?string $payload): void
    {
        $this->setData(self::PAYLOAD, $payload);
    }

    /**
     * @inheritdoc
     */
    public function getCreatedAt(): ?string
    {
        $value = $this->_get(self::CREATED_AT);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setCreatedAt(?string $createdAt): void
    {
        $this->setData(self::CREATED_AT, $createdAt);
    }

    /**
     * @inheritdoc
     */
    public function getUpdatedAt(): ?string
    {
        $value = $this->_get(self::UPDATED_AT);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setUpdatedAt(?string $updatedAt): void
    {
        $this->setData(self::UPDATED_AT, $updatedAt);
    }

    /**
     * Get all values.
     *
     * @return array
     */
    public function toArray(): array
    {
        return parent::__toArray();
    }
}
