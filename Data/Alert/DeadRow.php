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

namespace MageTips\Odoo\Data\Alert;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * One export that failed for good.
 *
 * @since 1.0.0
 */
class DeadRow extends AbstractSimpleObject
{
    private const TYPE = 'type';
    private const REFERENCE = 'reference';
    private const ERROR = 'error';

    /**
     * Get what was exported.
     *
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->_get(self::TYPE);
    }

    /**
     * Set what was exported.
     *
     * @param string|null $type
     * @return void
     */
    public function setType(?string $type): void
    {
        $this->setData(self::TYPE, $type);
    }

    /**
     * Get the order number, SKU or credit memo number.
     *
     * @return string|null
     */
    public function getReference(): ?string
    {
        return $this->_get(self::REFERENCE);
    }

    /**
     * Set the order number, SKU or credit memo number.
     *
     * @param string|null $reference
     * @return void
     */
    public function setReference(?string $reference): void
    {
        $this->setData(self::REFERENCE, $reference);
    }

    /**
     * Get the error message.
     *
     * @return string|null
     */
    public function getError(): ?string
    {
        return $this->_get(self::ERROR);
    }

    /**
     * Set the error message.
     *
     * @param string|null $error
     * @return void
     */
    public function setError(?string $error): void
    {
        $this->setData(self::ERROR, $error);
    }
}
