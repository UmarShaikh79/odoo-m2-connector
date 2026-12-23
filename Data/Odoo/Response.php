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

namespace MageTips\Odoo\Data\Odoo;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * An HTTP answer of Odoo.
 *
 * @since 1.0.0
 */
class Response extends AbstractSimpleObject
{
    private const STATUS = 'status';
    private const BODY = 'body';

    /**
     * Get the HTTP status.
     *
     * @return int|null
     */
    public function getStatus(): ?int
    {
        return $this->_get(self::STATUS);
    }

    /**
     * Set the HTTP status.
     *
     * @param int|null $status
     * @return void
     */
    public function setStatus(?int $status): void
    {
        $this->setData(self::STATUS, $status);
    }

    /**
     * Get the body.
     *
     * @return string|null
     */
    public function getBody(): ?string
    {
        return $this->_get(self::BODY);
    }

    /**
     * Set the body.
     *
     * @param string|null $body
     * @return void
     */
    public function setBody(?string $body): void
    {
        $this->setData(self::BODY, $body);
    }
}
