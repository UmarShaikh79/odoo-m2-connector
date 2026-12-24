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

use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\PaymentException;
use MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper;
use MageTips\Odoo\Mapper\Payment\RefundTenderMapper;
use MageTips\Odoo\Service\Export\Payment\ResolveJournalService;
use MageTips\Odoo\Service\Export\Price\ResolveCurrencyService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;

/**
 * Creates the draft outgoing payment of a refund. Safe to call twice.
 *
 * @since 1.0.0
 */
class ExportRefundPaymentService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Payment\RefundTenderMapper */
    private $tenderMapper;

    /** @var \MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper */
    private $payloadMapper;

    /** @var \MageTips\Odoo\Service\Export\Payment\ResolveJournalService */
    private $resolveJournal;

    /** @var \MageTips\Odoo\Service\Export\Price\ResolveCurrencyService */
    private $resolveCurrency;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param OdooClient $odoo
     * @param RefundTenderMapper $tenderMapper
     * @param PaymentPayloadMapper $payloadMapper
     * @param ResolveJournalService $resolveJournal
     * @param ResolveCurrencyService $resolveCurrency
     * @param StorePayloadService $storePayload
     * @param Config $config
     */
    public function __construct(
        OdooClient $odoo,
        RefundTenderMapper $tenderMapper,
        PaymentPayloadMapper $payloadMapper,
        ResolveJournalService $resolveJournal,
        ResolveCurrencyService $resolveCurrency,
        StorePayloadService $storePayload,
        Config $config
    ) {
        $this->odoo = $odoo;
        $this->tenderMapper = $tenderMapper;
        $this->payloadMapper = $payloadMapper;
        $this->resolveJournal = $resolveJournal;
        $this->resolveCurrency = $resolveCurrency;
        $this->storePayload = $storePayload;
        $this->config = $config;
    }

    /**
     * Create the payment, if the order was paid with a method that is sent to Odoo.
     *
     * @param CreditmemoInterface $creditmemo
     * @param OrderInterface $order
     * @param array $sale Odoo sale order
     * @return void
     * @throws PaymentException
     */
    public function execute(CreditmemoInterface $creditmemo, OrderInterface $order, array $sale): void
    {
        $line = $this->tenderMapper->map($creditmemo, $order);
        if (!$line) {
            return;
        }

        $number = (string)$line->getOrderNumber();
        $existing = $this->odoo->call('account.payment', 'search', [
            'domain' => [
                [$this->payloadMapper->getReferenceField(), '=', $number],
                ['payment_type', '=', 'outbound'],
                ['state', 'not in', ['cancel', 'canceled']],
            ],
            'limit' => 1,
        ]);
        if (!empty($existing)) {
            return;
        }

        $journalId = $this->resolveJournal->execute($this->config->getPaymentJournals()[$line->getMethod()]);
        $currencyId = $this->resolveCurrency->execute((string)$line->getCurrencyCode());
        $partnerId = (int)$sale['partner_id'][0];

        $payload = $this->payloadMapper->map($line, $partnerId, $journalId, $currencyId, 'outbound');
        $this->storePayload->execute('export', 'refund_payment', $number, 'account.payment', $payload);
        $this->odoo->call('account.payment', 'create', ['vals_list' => [$payload]]);
    }
}
