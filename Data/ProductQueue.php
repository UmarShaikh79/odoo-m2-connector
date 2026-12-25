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
use MageTips\Odoo\Api\Data\ProductQueueInterface;

/**
 * One queued product.
 *
 * @since 1.0.0
 */
class ProductQueue extends AbstractSimpleObject implements ProductQueueInterface
{
    /**
     * @inheritdoc
     */
    public function getProductId(): ?int
    {
        $value = $this->_get(self::PRODUCT_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setProductId(?int $productId): void
    {
        $this->setData(self::PRODUCT_ID, $productId);
    }

    /**
     * @inheritdoc
     */
    public function getSku(): ?string
    {
        $value = $this->_get(self::SKU);

        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setSku(?string $sku): void
    {
        $this->setData(self::SKU, $sku);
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
    public function getOdooTemplateId(): ?int
    {
        $value = $this->_get(self::ODOO_TEMPLATE_ID);

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setOdooTemplateId(?int $odooTemplateId): void
    {
        $this->setData(self::ODOO_TEMPLATE_ID, $odooTemplateId);
    }
}
