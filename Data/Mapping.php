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
use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * Field mapping.
 *
 * @since 1.0.0
 */
class Mapping extends AbstractSimpleObject implements MappingInterface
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
    public function getScope(): ?string
    {
        $value = $this->_get(self::SCOPE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setScope(?string $scope): void
    {
        $this->setData(self::SCOPE, $scope);
    }

    /**
     * @inheritdoc
     */
    public function getScopeId(): ?int
    {
        $value = $this->_get(self::SCOPE_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setScopeId(?int $scopeId): void
    {
        $this->setData(self::SCOPE_ID, $scopeId);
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
    public function getOdooModel(): ?string
    {
        $value = $this->_get(self::ODOO_MODEL);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setOdooModel(?string $odooModel): void
    {
        $this->setData(self::ODOO_MODEL, $odooModel);
    }

    /**
     * @inheritdoc
     */
    public function getOdooField(): ?string
    {
        $value = $this->_get(self::ODOO_FIELD);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setOdooField(?string $odooField): void
    {
        $this->setData(self::ODOO_FIELD, $odooField);
    }

    /**
     * @inheritdoc
     */
    public function getSourceType(): ?string
    {
        $value = $this->_get(self::SOURCE_TYPE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setSourceType(?string $sourceType): void
    {
        $this->setData(self::SOURCE_TYPE, $sourceType);
    }

    /**
     * @inheritdoc
     */
    public function getMagentoField(): ?string
    {
        $value = $this->_get(self::MAGENTO_FIELD);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setMagentoField(?string $magentoField): void
    {
        $this->setData(self::MAGENTO_FIELD, $magentoField);
    }

    /**
     * @inheritdoc
     */
    public function getConversion(): ?string
    {
        $value = $this->_get(self::CONVERSION);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setConversion(?string $conversion): void
    {
        $this->setData(self::CONVERSION, $conversion);
    }

    /**
     * @inheritdoc
     */
    public function getValueMap(): ?string
    {
        $value = $this->_get(self::VALUE_MAP);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setValueMap(?string $valueMap): void
    {
        $this->setData(self::VALUE_MAP, $valueMap);
    }

    /**
     * @inheritdoc
     */
    public function getDefaultValue(): ?string
    {
        $value = $this->_get(self::DEFAULT_VALUE);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setDefaultValue(?string $defaultValue): void
    {
        $this->setData(self::DEFAULT_VALUE, $defaultValue);
    }

    /**
     * @inheritdoc
     */
    public function getIsRequired(): ?bool
    {
        $value = $this->_get(self::IS_REQUIRED);

        return $value === null ? null : (bool)$value;
    }

    /**
     * @inheritdoc
     */
    public function setIsRequired(?bool $isRequired): void
    {
        $this->setData(self::IS_REQUIRED, $isRequired);
    }

    /**
     * @inheritdoc
     */
    public function getSendOn(): ?string
    {
        $value = $this->_get(self::SEND_ON);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setSendOn(?string $sendOn): void
    {
        $this->setData(self::SEND_ON, $sendOn);
    }

    /**
     * @inheritdoc
     */
    public function getIsActive(): ?bool
    {
        $value = $this->_get(self::IS_ACTIVE);

        return $value === null ? null : (bool)$value;
    }

    /**
     * @inheritdoc
     */
    public function setIsActive(?bool $isActive): void
    {
        $this->setData(self::IS_ACTIVE, $isActive);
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
