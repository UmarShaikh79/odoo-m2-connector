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
use MageTips\Odoo\Api\Data\PayloadLogInterface;

/**
 * Payload log record.
 *
 * @since 1.0.0
 */
class PayloadLog extends AbstractSimpleObject implements PayloadLogInterface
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
    public function getDirection(): ?string
    {
        $value = $this->_get(self::DIRECTION);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setDirection(?string $direction): void
    {
        $this->setData(self::DIRECTION, $direction);
    }

    /**
     * @inheritdoc
     */
    public function getEntityType(): ?string
    {
        $value = $this->_get(self::ENTITY_TYPE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setEntityType(?string $entityType): void
    {
        $this->setData(self::ENTITY_TYPE, $entityType);
    }

    /**
     * @inheritdoc
     */
    public function getReference(): ?string
    {
        $value = $this->_get(self::REFERENCE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setReference(?string $reference): void
    {
        $this->setData(self::REFERENCE, $reference);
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
     * Get all values.
     *
     * @return array
     */
    public function toArray(): array
    {
        return parent::__toArray();
    }
}
