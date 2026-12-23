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

namespace MageTips\Odoo\Data\PayloadView;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * One value of a payload, ready to show.
 *
 * @since 1.0.0
 */
class Value extends AbstractSimpleObject
{
    private const LABEL = 'label';
    private const TEXT = 'text';
    private const HIDDEN = 'hidden';

    /**
     * Get the field label.
     *
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->_get(self::LABEL);
    }

    /**
     * Set the field label.
     *
     * @param string|null $label
     * @return void
     */
    public function setLabel(?string $label): void
    {
        $this->setData(self::LABEL, $label);
    }

    /**
     * Get the readable text.
     *
     * @return string|null
     */
    public function getText(): ?string
    {
        return $this->_get(self::TEXT);
    }

    /**
     * Set the readable text.
     *
     * @param string|null $text
     * @return void
     */
    public function setText(?string $text): void
    {
        $this->setData(self::TEXT, $text);
    }

    /**
     * Get whether the value was masked.
     *
     * @return bool|null
     */
    public function isHidden(): ?bool
    {
        return $this->_get(self::HIDDEN);
    }

    /**
     * Set whether the value was masked.
     *
     * @param bool|null $hidden
     * @return void
     */
    public function setHidden(?bool $hidden): void
    {
        $this->setData(self::HIDDEN, $hidden);
    }
}
