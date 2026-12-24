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

namespace MageTips\Odoo\Mapper\Payment;

use MageTips\Odoo\Data\Odoo\TenderLine;
use MageTips\Odoo\System\Config;

/**
 * Turns a tender line into the values of an Odoo customer payment.
 *
 * @since 1.0.0
 */
class PaymentPayloadMapper
{
    /** The first version that calls the text of a payment "memo". Before it was "ref". */
    private const FIRST_MEMO_VERSION = 18;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Get the Odoo field that holds the order number.
     *
     * @return string
     */
    public function getReferenceField(): string
    {
        return $this->config->getOdooVersion() < self::FIRST_MEMO_VERSION ? 'ref' : 'memo';
    }

    /**
     * Map the tender line.
     *
     * @param TenderLine $line
     * @param int $partnerId
     * @param int $journalId
     * @param int $currencyId
     * @param string $type inbound, or outbound for a refund
     * @return array
     */
    public function map(
        TenderLine $line,
        int $partnerId,
        int $journalId,
        int $currencyId,
        string $type = 'inbound'
    ): array {
        return [
            'payment_type' => $type,
            'partner_type' => 'customer',
            'partner_id' => $partnerId,
            'journal_id' => $journalId,
            'amount' => $line->getAmount(),
            'currency_id' => $currencyId,
            'date' => $line->getDate(),
            $this->getReferenceField() => $line->getOrderNumber(),
            'payment_reference' => $line->getTransactionId() ?? false,
        ];
    }
}
