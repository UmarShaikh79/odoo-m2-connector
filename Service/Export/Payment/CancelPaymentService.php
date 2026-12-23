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
use MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;

/**
 * Cancels the draft payment of a cancelled order. A posted payment is left to finance.
 *
 * @since 1.0.0
 */
class CancelPaymentService
{
    private const CANCELLED_STATES = ['cancel', 'canceled'];

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper */
    private $payloadMapper;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param OdooClient $odoo
     * @param PaymentPayloadMapper $payloadMapper
     * @param Config $config
     */
    public function __construct(
        OdooClient $odoo,
        PaymentPayloadMapper $payloadMapper,
        Config $config
    ) {
        $this->odoo = $odoo;
        $this->payloadMapper = $payloadMapper;
        $this->config = $config;
    }

    /**
     * Cancel the payment of an order.
     *
     * @param string $incrementId
     * @return void
     * @throws PaymentException The payment is already posted
     */
    public function execute(string $incrementId): void
    {
        // Shops that send no payments may have an Odoo user without accounting rights.
        if (empty($this->config->getPaymentJournals())) {
            return;
        }

        $payments = $this->odoo->call('account.payment', 'search_read', [
            'domain' => [
                [$this->payloadMapper->getReferenceField(), '=', $incrementId],
                ['payment_type', '=', 'inbound'],
                ['state', 'not in', self::CANCELLED_STATES],
            ],
            'fields' => ['state'],
        ]);
        foreach ($payments as $payment) {
            if ($payment['state'] !== 'draft') {
                throw new PaymentException(__(
                    'The payment of order %1 is already posted in Odoo. Refund it there.',
                    $incrementId
                ));
            }

            $this->odoo->call('account.payment', 'action_cancel', ['ids' => [(int)$payment['id']]]);
        }
    }
}
