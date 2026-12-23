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

/**
 * The export state of one product.
 *
 * @since 1.0.0
 */
class ProductQueue extends AbstractSimpleObject
{
    private const PRODUCT_ID = 'product_id';
    private const SKU = 'sku';
    private const STATUS = 'status';
    private const ATTEMPTS = 'attempts';

    /**
     * Get the product ID.
     *
     * @return int|null
     */
    public function getProductId(): ?int
    {
        return $this->_get(self::PRODUCT_ID);
    }

    /**
     * Set the product ID.
     *
     * @param int|null $productId
     * @return void
     */
    public function setProductId(?int $productId): void
    {
        $this->setData(self::PRODUCT_ID, $productId);
    }

    /**
     * Get the SKU.
     *
     * @return string|null
     */
    public function getSku(): ?string
    {
        return $this->_get(self::SKU);
    }

    /**
     * Set the SKU.
     *
     * @param string|null $sku
     * @return void
     */
    public function setSku(?string $sku): void
    {
        $this->setData(self::SKU, $sku);
    }

    /**
     * Get the state.
     *
     * @return string|null
     */
    public function getStatus(): ?string
    {
        return $this->_get(self::STATUS);
    }

    /**
     * Set the state.
     *
     * @param string|null $status
     * @return void
     */
    public function setStatus(?string $status): void
    {
        $this->setData(self::STATUS, $status);
    }

    /**
     * Get the attempts so far.
     *
     * @return int|null
     */
    public function getAttempts(): ?int
    {
        return $this->_get(self::ATTEMPTS);
    }

    /**
     * Set the attempts so far.
     *
     * @param int|null $attempts
     * @return void
     */
    public function setAttempts(?int $attempts): void
    {
        $this->setData(self::ATTEMPTS, $attempts);
    }
}
