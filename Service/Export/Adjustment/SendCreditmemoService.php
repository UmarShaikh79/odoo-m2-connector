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
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Api\CreditmemoRepositoryInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Sends one credit memo: credit note, refund payment and return receipt.
 *
 * @since 1.0.0
 */
class SendCreditmemoService
{
    /** @var \Magento\Sales\Api\CreditmemoRepositoryInterface */
    private $creditmemos;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\ExportCreditNoteService */
    private $exportCreditNote;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\ExportRefundPaymentService */
    private $exportRefundPayment;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\CreateReturnService */
    private $createReturn;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\ReduceOrderService */
    private $reduceOrder;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param CreditmemoRepositoryInterface $creditmemos
     * @param ExportCreditNoteService $exportCreditNote
     * @param ExportRefundPaymentService $exportRefundPayment
     * @param CreateReturnService $createReturn
     * @param ReduceOrderService $reduceOrder
     * @param Config $config
     * @param Json $json
     * @param MessageFormatter $formatter
     * @param LoggerInterface $logger
     */
    public function __construct(
        CreditmemoRepositoryInterface $creditmemos,
        ExportCreditNoteService $exportCreditNote,
        ExportRefundPaymentService $exportRefundPayment,
        CreateReturnService $createReturn,
        ReduceOrderService $reduceOrder,
        Config $config,
        Json $json,
        MessageFormatter $formatter,
        LoggerInterface $logger
    ) {
        $this->creditmemos = $creditmemos;
        $this->exportCreditNote = $exportCreditNote;
        $this->exportRefundPayment = $exportRefundPayment;
        $this->createReturn = $createReturn;
        $this->reduceOrder = $reduceOrder;
        $this->config = $config;
        $this->json = $json;
        $this->formatter = $formatter;
        $this->logger = $logger;
    }

    /**
     * Send the credit memo.
     *
     * @param AdjustmentInterface $adjustment
     * @param OrderInterface $order
     * @param array $sale Sale order in Odoo
     * @return Phrase Text for the order history
     */
    public function execute(AdjustmentInterface $adjustment, OrderInterface $order, array $sale): Phrase
    {
        $number = (string)$adjustment->getReference();
        // First, and also without credit notes: the warehouse must not ship what was refunded.
        $isLowered = $this->reduceOrder->execute($order, $sale);
        if (!$this->config->isCreditmemoExportEnabled()) {
            return $this->describeOrderOnly($number, $isLowered);
        }

        $creditmemo = $this->creditmemos->get((int)$adjustment->getSourceId());
        $warning = $this->exportCreditNote->execute($creditmemo, $order, $sale);
        $this->exportRefundPayment->execute($creditmemo, $order, $sale);
        $this->returnItems($adjustment, $sale);

        if (!$warning) {
            return __('Credit memo %1 sent to Odoo', $number);
        }

        $this->logger->warning($this->formatter->english($warning), ['creditmemo' => $number]);

        return __('Credit memo %1 sent to Odoo. %2', $number, $warning);
    }

    /**
     * Describe a credit memo that only concerns the order.
     *
     * @param string $number
     * @param bool $isLowered
     * @return Phrase
     */
    private function describeOrderOnly(string $number, bool $isLowered): Phrase
    {
        if ($isLowered) {
            return __('Odoo order lowered for credit memo %1', $number);
        }

        return __('Credit memo %1: nothing to change in Odoo', $number);
    }

    /**
     * Expect the returned items in the Odoo warehouse, unless Magento owns the stock.
     *
     * @param AdjustmentInterface $adjustment
     * @param array $sale
     * @return void
     */
    private function returnItems(AdjustmentInterface $adjustment, array $sale): void
    {
        if (!$adjustment->getReturnItems()) {
            return;
        }

        if ($this->config->isStockExportEnabled()) {
            return;
        }

        $items = (array)$this->json->unserialize($adjustment->getReturnItems());
        $this->createReturn->execute((string)$adjustment->getReference(), $sale, $items);
    }
}
