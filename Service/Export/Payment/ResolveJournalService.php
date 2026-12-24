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

namespace MageTips\Odoo\Service\Export\Payment;

use MageTips\Odoo\Exception\PaymentException;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds an Odoo bank or cash journal by its short code.
 *
 * @since 1.0.0
 */
class ResolveJournalService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(
        OdooClient $odoo
    ) {
        $this->odoo = $odoo;
    }

    /**
     * Get the journal ID.
     *
     * @param string $code
     * @return int
     * @throws PaymentException
     */
    public function execute(string $code): int
    {
        $ids = $this->odoo->call('account.journal', 'search', [
            'domain' => [['code', '=', $code], ['type', 'in', ['bank', 'cash']]],
            'limit' => 1,
        ]);
        if (empty($ids)) {
            throw new PaymentException(__('Odoo has no bank or cash journal with the code %1', $code));
        }

        return (int)$ids[0];
    }
}
