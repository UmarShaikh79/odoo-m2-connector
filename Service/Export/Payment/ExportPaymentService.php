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

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\CurrencyException;
use MageTips\Odoo\Exception\PaymentException;
use MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper;
use MageTips\Odoo\Mapper\Payment\TenderLinesMapper;
use MageTips\Odoo\Service\Export\Price\ResolveCurrencyService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;

/**
 * Creates the draft customer payment of an order in Odoo. Finance checks and posts it.
 *
 * Safe to call twice: it looks for the payment before creating it.
 *
 * @since 1.0.0
 */
class ExportPaymentService
{
    /** Odoo 17 says "cancel", newer versions "canceled". */
    private const CANCELLED_STATES = ['cancel', 'canceled'];

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Payment\TenderLinesMapper */
    private $tenderLines;

    /** @var \MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper */
    private $payloadMapper;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\Service\Export\Price\ResolveCurrencyService */
    private $resolveCurrency;

    /**
     * @param OdooClient $odoo
     * @param TenderLinesMapper $tenderLines
     * @param PaymentPayloadMapper $payloadMapper
     * @param Config $config
     * @param StorePayloadService $storePayload
     * @param ResolveCurrencyService $resolveCurrency
     */
    public function __construct(
        OdooClient $odoo,
        TenderLinesMapper $tenderLines,
        PaymentPayloadMapper $payloadMapper,
        Config $config,
        StorePayloadService $storePayload,
        ResolveCurrencyService $resolveCurrency
    ) {
        $this->odoo = $odoo;
        $this->tenderLines = $tenderLines;
        $this->payloadMapper = $payloadMapper;
        $this->config = $config;
        $this->storePayload = $storePayload;
        $this->resolveCurrency = $resolveCurrency;
    }

    /**
     * Create the payment, if the order has one to send.
     *
     * @param OrderInterface $order
     * @param int $saleId Odoo sale.order ID
     * @return void
     * @throws PaymentException Unknown journal
     * @throws CurrencyException
     */
    public function execute(OrderInterface $order, int $saleId): void
    {
        $line = $this->tenderLines->map($order);
        if (!$line) {
            return;
        }

        $existing = $this->odoo->call('account.payment', 'search', [
            'domain' => [
                [$this->payloadMapper->getReferenceField(), '=', $line->getOrderNumber()],
                ['payment_type', '=', 'inbound'],
                ['state', 'not in', self::CANCELLED_STATES],
            ],
            'limit' => 1,
        ]);
        if (!empty($existing)) {
            return;
        }

        $journalId = $this->getJournalId($this->config->getPaymentJournals()[$line->getMethod()]);
        $currencyId = $this->resolveCurrency->execute((string)$line->getCurrencyCode());
        // The customer of the Odoo order, which for a company buyer is not the buyer's own contact.
        $sale = $this->odoo->call('sale.order', 'read', ['ids' => [$saleId], 'fields' => ['partner_id']]);
        $partnerId = (int)$sale[0]['partner_id'][0];

        $payload = $this->payloadMapper->map($line, $partnerId, $journalId, $currencyId);
        $number = (string)$line->getOrderNumber();
        $this->storePayload->execute('export', 'payment', $number, 'account.payment', $payload);
        $this->odoo->call('account.payment', 'create', ['vals_list' => [$payload]]);
    }

    /**
     * Find the bank or cash journal by its short code.
     *
     * @param string $code
     * @return int
     * @throws PaymentException
     */
    private function getJournalId(string $code): int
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
