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

namespace MageTips\Odoo\Mapper\Customer;

use MageTips\Odoo\Data\Odoo\PartnerMatch;

/**
 * Builds the match of a buyer in Odoo.
 *
 * @since 1.0.0
 */
class PartnerMatchMapper
{
    /**
     * Map the IDs.
     *
     * @param int $partnerId
     * @param int $accountId The company of a company contact, otherwise the buyer
     * @return PartnerMatch
     */
    public function map(int $partnerId, int $accountId): PartnerMatch
    {
        $match = new PartnerMatch();
        $match->setPartnerId($partnerId);
        $match->setAccountId($accountId);

        return $match;
    }
}
