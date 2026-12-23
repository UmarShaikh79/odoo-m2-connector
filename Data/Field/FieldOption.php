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

namespace MageTips\Odoo\Data\Field;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * A field that can be picked in a mapping.
 *
 * @since 1.0.0
 */
class FieldOption extends AbstractSimpleObject
{
    private const CODE = 'code';
    private const LABEL = 'label';
    private const TYPE = 'type';
    private const SOURCE_TYPE = 'source_type';
    private const IS_REQUIRED = 'is_required';

    /**
     * Get the field name.
     *
     * @return string|null
     */
    public function getCode(): ?string
    {
        return $this->_get(self::CODE);
    }

    /**
     * Set the field name.
     *
     * @param string|null $code
     * @return void
     */
    public function setCode(?string $code): void
    {
        $this->setData(self::CODE, $code);
    }

    /**
     * Get the readable name.
     *
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->_get(self::LABEL);
    }

    /**
     * Set the readable name.
     *
     * @param string|null $label
     * @return void
     */
    public function setLabel(?string $label): void
    {
        $this->setData(self::LABEL, $label);
    }

    /**
     * Get the value type.
     *
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->_get(self::TYPE);
    }

    /**
     * Set the value type.
     *
     * @param string|null $type
     * @return void
     */
    public function setType(?string $type): void
    {
        $this->setData(self::TYPE, $type);
    }

    /**
     * Get where the value comes from.
     *
     * @return string|null
     */
    public function getSourceType(): ?string
    {
        return $this->_get(self::SOURCE_TYPE);
    }

    /**
     * Set where the value comes from.
     *
     * @param string|null $sourceType
     * @return void
     */
    public function setSourceType(?string $sourceType): void
    {
        $this->setData(self::SOURCE_TYPE, $sourceType);
    }

    /**
     * Get whether Odoo requires it.
     *
     * @return bool|null
     */
    public function getIsRequired(): ?bool
    {
        return $this->_get(self::IS_REQUIRED);
    }

    /**
     * Set whether Odoo requires it.
     *
     * @param bool|null $isRequired
     * @return void
     */
    public function setIsRequired(?bool $isRequired): void
    {
        $this->setData(self::IS_REQUIRED, $isRequired);
    }
}
