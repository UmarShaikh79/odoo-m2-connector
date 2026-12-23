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

namespace MageTips\Odoo\Service\Export\Price;

use MageTips\Odoo\Exception\CurrencyException;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds the Odoo currency of a currency code.
 *
 * @since 1.0.0
 */
class ResolveCurrencyService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(OdooClient $odoo)
    {
        $this->odoo = $odoo;
    }

    /**
     * Get the ID of an active currency.
     *
     * @param string $code For example EUR
     * @return int
     * @throws CurrencyException
     */
    public function execute(string $code): int
    {
        $ids = $this->odoo->call('res.currency', 'search', ['domain' => [['name', '=', $code]], 'limit' => 1]);
        if (empty($ids)) {
            throw new CurrencyException(__('The currency %1 is not active in Odoo', $code));
        }

        return (int)$ids[0];
    }
}
