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
 * The Odoo partner an order belongs to.
 *
 * @since 1.0.0
 */
class PartnerMatch extends AbstractSimpleObject
{
    private const PARTNER_ID = 'partner_id';
    private const ACCOUNT_ID = 'account_id';

    /**
     * Get the buyer.
     *
     * @return int|null
     */
    public function getPartnerId(): ?int
    {
        return $this->_get(self::PARTNER_ID);
    }

    /**
     * Set the buyer.
     *
     * @param int|null $partnerId
     * @return void
     */
    public function setPartnerId(?int $partnerId): void
    {
        $this->setData(self::PARTNER_ID, $partnerId);
    }

    /**
     * Get the partner the address contacts belong to.
     *
     * @return int|null
     */
    public function getAccountId(): ?int
    {
        return $this->_get(self::ACCOUNT_ID);
    }

    /**
     * Set the partner the address contacts belong to.
     *
     * @param int|null $accountId
     * @return void
     */
    public function setAccountId(?int $accountId): void
    {
        $this->setData(self::ACCOUNT_ID, $accountId);
    }
}
