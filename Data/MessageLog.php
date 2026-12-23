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
use MageTips\Odoo\Api\Data\MessageLogInterface;

/**
 * Order log record.
 *
 * @since 1.0.0
 */
class MessageLog extends AbstractSimpleObject implements MessageLogInterface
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
    public function getOrderId(): ?int
    {
        $value = $this->_get(self::ORDER_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setOrderId(?int $orderId): void
    {
        $this->setData(self::ORDER_ID, $orderId);
    }

    /**
     * @inheritdoc
     */
    public function getIncrementId(): ?string
    {
        $value = $this->_get(self::INCREMENT_ID);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setIncrementId(?string $incrementId): void
    {
        $this->setData(self::INCREMENT_ID, $incrementId);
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
    public function getCancelRequested(): ?int
    {
        $value = $this->_get(self::CANCEL_REQUESTED);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setCancelRequested(?int $cancelRequested): void
    {
        $this->setData(self::CANCEL_REQUESTED, $cancelRequested);
    }

    /**
     * @inheritdoc
     */
    public function getOdooOrderId(): ?int
    {
        $value = $this->_get(self::ODOO_ORDER_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setOdooOrderId(?int $odooOrderId): void
    {
        $this->setData(self::ODOO_ORDER_ID, $odooOrderId);
    }

    /**
     * @inheritdoc
     */
    public function getLastError(): ?string
    {
        $value = $this->_get(self::LAST_ERROR);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setLastError(?string $lastError): void
    {
        $this->setData(self::LAST_ERROR, $lastError);
    }

    /**
     * @inheritdoc
     */
    public function getNextAttemptAt(): ?string
    {
        $value = $this->_get(self::NEXT_ATTEMPT_AT);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setNextAttemptAt(?string $nextAttemptAt): void
    {
        $this->setData(self::NEXT_ATTEMPT_AT, $nextAttemptAt);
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
