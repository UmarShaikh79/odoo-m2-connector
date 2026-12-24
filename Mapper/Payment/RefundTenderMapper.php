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

use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\TenderLine;
use MageTips\Odoo\System\Config;

/**
 * Credit memo to the money that goes back.
 *
 * @since 1.0.0
 */
class RefundTenderMapper
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(
        Config $config
    ) {
        $this->config = $config;
    }

    /**
     * Map the credit memo.
     *
     * @param CreditmemoInterface $creditmemo
     * @param OrderInterface $order
     * @return TenderLine|null Null when the method has no journal or nothing is refunded
     */
    public function map(CreditmemoInterface $creditmemo, OrderInterface $order): ?TenderLine
    {
        $payment = $order->getPayment();
        if (!$payment) {
            return null;
        }

        $method = (string)$payment->getMethod();
        if (!isset($this->config->getPaymentJournals()[$method])) {
            return null;
        }

        $amount = (float)$creditmemo->getGrandTotal();
        if ($amount <= 0) {
            return null;
        }

        $line = new TenderLine();
        $line->setMethod($method);
        $line->setAmount($amount);
        $line->setCurrencyCode((string)$creditmemo->getOrderCurrencyCode());
        $line->setDate(substr((string)($creditmemo->getCreatedAt() ?: gmdate('Y-m-d')), 0, 10));
        $line->setOrderNumber((string)$creditmemo->getIncrementId());
        $line->setTransactionId($creditmemo->getTransactionId() ?: null);

        return $line;
    }
}
