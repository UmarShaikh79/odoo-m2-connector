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
use MageTips\Odoo\Api\Data\AdjustmentInterface;

/**
 * One queued refund or partial cancellation.
 *
 * @since 1.0.0
 */
class Adjustment extends AbstractSimpleObject implements AdjustmentInterface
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
    public function getType(): ?string
    {
        $value = $this->_get(self::TYPE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setType(?string $type): void
    {
        $this->setData(self::TYPE, $type);
    }

    /**
     * @inheritdoc
     */
    public function getSourceId(): ?int
    {
        $value = $this->_get(self::SOURCE_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setSourceId(?int $sourceId): void
    {
        $this->setData(self::SOURCE_ID, $sourceId);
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
    public function getStateKey(): ?string
    {
        $value = $this->_get(self::STATE_KEY);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setStateKey(?string $stateKey): void
    {
        $this->setData(self::STATE_KEY, $stateKey);
    }

    /**
     * @inheritdoc
     */
    public function getReturnItems(): ?string
    {
        $value = $this->_get(self::RETURN_ITEMS);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setReturnItems(?string $returnItems): void
    {
        $this->setData(self::RETURN_ITEMS, $returnItems);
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
}
