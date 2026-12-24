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

use Magento\Framework\Phrase;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Mapper\Creditmemo\CreditmemoLinesMapper;
use MageTips\Odoo\Mapper\Creditmemo\CreditNotePayloadMapper;
use MageTips\Odoo\Service\Export\Price\ResolveCurrencyService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Creates the draft credit note of a credit memo. Safe to call twice.
 *
 * @since 1.0.0
 */
class ExportCreditNoteService
{
    /** Totals closer than this are treated as equal (cent rounding). */
    private const TOTAL_TOLERANCE = 0.05;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Creditmemo\CreditmemoLinesMapper */
    private $linesMapper;

    /** @var \MageTips\Odoo\Mapper\Creditmemo\CreditNotePayloadMapper */
    private $payloadMapper;

    /** @var \MageTips\Odoo\Service\Export\Price\ResolveCurrencyService */
    private $resolveCurrency;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /**
     * @param OdooClient $odoo
     * @param CreditmemoLinesMapper $linesMapper
     * @param CreditNotePayloadMapper $payloadMapper
     * @param ResolveCurrencyService $resolveCurrency
     * @param StorePayloadService $storePayload
     */
    public function __construct(
        OdooClient $odoo,
        CreditmemoLinesMapper $linesMapper,
        CreditNotePayloadMapper $payloadMapper,
        ResolveCurrencyService $resolveCurrency,
        StorePayloadService $storePayload
    ) {
        $this->odoo = $odoo;
        $this->linesMapper = $linesMapper;
        $this->payloadMapper = $payloadMapper;
        $this->resolveCurrency = $resolveCurrency;
        $this->storePayload = $storePayload;
    }

    /**
     * Create the credit note, unless it exists.
     *
     * @param CreditmemoInterface $creditmemo
     * @param OrderInterface $order
     * @param array $sale Odoo sale order
     * @return Phrase|null Warning when the Odoo total differs from the Magento total
     * @throws PermanentException
     * @throws TransientException
     */
    public function execute(CreditmemoInterface $creditmemo, OrderInterface $order, array $sale): ?Phrase
    {
        $number = (string)$creditmemo->getIncrementId();
        $existing = $this->odoo->call('account.move', 'search', [
            'domain' => [
                ['move_type', '=', 'out_refund'],
                ['ref', '=', $number],
                ['invoice_origin', '=', $sale['name']],
                ['state', '!=', 'cancel'],
            ],
            'limit' => 1,
        ]);
        if (!empty($existing)) {
            return null;
        }

        $lines = $this->linesMapper->map($creditmemo, $order);
        $currencyId = $this->resolveCurrency->execute((string)$creditmemo->getOrderCurrencyCode());
        $payload = $this->payloadMapper->map($creditmemo, $lines, $sale, $currencyId);
        $this->storePayload->execute('export', 'creditmemo', $number, 'account.move', $payload);
        $created = $this->odoo->call('account.move', 'create', ['vals_list' => [$payload]]);

        return $this->compareTotals((int)$created[0], $creditmemo);
    }

    /**
     * Compare the Odoo total with the Magento total.
     *
     * @param int $moveId
     * @param CreditmemoInterface $creditmemo
     * @return Phrase|null
     */
    private function compareTotals(int $moveId, CreditmemoInterface $creditmemo): ?Phrase
    {
        try {
            $move = $this->odoo->call('account.move', 'read', ['ids' => [$moveId], 'fields' => ['amount_total']]);
        } catch (TransientException | PermanentException) {
            return null; // the credit note exists; a failed check must not fail the export
        }

        $odooTotal = (float)$move[0]['amount_total'];
        $total = (float)$creditmemo->getGrandTotal();
        if (abs($odooTotal - $total) <= self::TOTAL_TOLERANCE) {
            return null;
        }

        return __(
            'Totals differ: Magento %1, Odoo %2',
            number_format($total, 2, '.', ''),
            number_format($odooTotal, 2, '.', '')
        );
    }
}
