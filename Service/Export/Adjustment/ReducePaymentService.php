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

namespace MageTips\Odoo\Service\Export\Adjustment;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\PaymentException;
use MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;

/**
 * Lowers the draft payment of an order after a partial cancellation.
 *
 * @since 1.0.0
 */
class ReducePaymentService
{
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
     * Set the payment to what the order is worth now.
     *
     * @param OrderInterface $order
     * @return void
     * @throws PaymentException The payment is already posted
     */
    public function execute(OrderInterface $order): void
    {
        // Shops that send no payments may have an Odoo user without accounting rights.
        if (empty($this->config->getPaymentJournals())) {
            return;
        }

        $amount = round((float)$order->getGrandTotal() - (float)$order->getTotalCanceled(), 2);
        $payments = $this->odoo->call('account.payment', 'search_read', [
            'domain' => [
                [$this->payloadMapper->getReferenceField(), '=', (string)$order->getIncrementId()],
                ['payment_type', '=', 'inbound'],
                ['state', 'not in', ['cancel', 'canceled']],
            ],
            'fields' => ['state', 'amount'],
        ]);
        foreach ($payments as $payment) {
            $this->lower($order, $payment, $amount);
        }
    }

    /**
     * Lower one payment.
     *
     * @param OrderInterface $order
     * @param array $payment
     * @param float $amount
     * @return void
     * @throws PaymentException
     */
    private function lower(OrderInterface $order, array $payment, float $amount): void
    {
        if ((float)$payment['amount'] <= $amount) {
            return;
        }

        if ($payment['state'] !== 'draft') {
            throw new PaymentException(__(
                'The payment of order %1 is already posted in Odoo. Refund it there.',
                $order->getIncrementId()
            ));
        }

        $ids = [(int)$payment['id']];
        $this->odoo->call('account.payment', 'write', ['ids' => $ids, 'vals' => ['amount' => $amount]]);
    }
}
