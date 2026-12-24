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

namespace MageTips\Odoo\Data\OrderSync;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * The configured rule of one situation.
 *
 * @since 1.0.0
 */
class StatusRule extends AbstractSimpleObject
{
    private const ACTION = 'action';
    private const STATUS = 'status';
    private const COMMENT = 'comment';
    private const NOTIFY = 'notify';

    /**
     * Get the action.
     *
     * @return string|null
     */
    public function getAction(): ?string
    {
        return $this->_get(self::ACTION);
    }

    /**
     * Set the action.
     *
     * @param string|null $action
     * @return void
     */
    public function setAction(?string $action): void
    {
        $this->setData(self::ACTION, $action);
    }

    /**
     * Get the Magento status.
     *
     * @return string|null
     */
    public function getStatus(): ?string
    {
        return $this->_get(self::STATUS);
    }

    /**
     * Set the Magento status.
     *
     * @param string|null $status
     * @return void
     */
    public function setStatus(?string $status): void
    {
        $this->setData(self::STATUS, $status);
    }

    /**
     * Get whether a comment is added.
     *
     * @return bool|null
     */
    public function getComment(): ?bool
    {
        return $this->_get(self::COMMENT);
    }

    /**
     * Set whether a comment is added.
     *
     * @param bool|null $comment
     * @return void
     */
    public function setComment(?bool $comment): void
    {
        $this->setData(self::COMMENT, $comment);
    }

    /**
     * Get whether the customer is emailed.
     *
     * @return bool|null
     */
    public function getNotify(): ?bool
    {
        return $this->_get(self::NOTIFY);
    }

    /**
     * Set whether the customer is emailed.
     *
     * @param bool|null $notify
     * @return void
     */
    public function setNotify(?bool $notify): void
    {
        $this->setData(self::NOTIFY, $notify);
    }
}
