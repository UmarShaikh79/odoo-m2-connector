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

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\TenderLine;

/**
 * The tender line of any payment method: the whole order total and the last transaction ID.
 *
 * @since 1.0.0
 */
class DefaultPaymentMapper implements PaymentMapperInterface
{
    /**
     * @inheritdoc
     */
    public function map(OrderInterface $order): TenderLine
    {
        $payment = $order->getPayment();
        $transactionId = (string)$payment->getLastTransId();
        $date = substr((string)$order->getCreatedAt(), 0, 10);

        $line = new TenderLine();
        $line->setMethod((string)$payment->getMethod());
        $line->setAmount(round((float)$order->getGrandTotal(), 2));
        $line->setCurrencyCode((string)$order->getOrderCurrencyCode());
        $line->setDate($date);
        $line->setOrderNumber((string)$order->getIncrementId());
        $line->setTransactionId($transactionId === '' ? null : $transactionId);

        return $line;
    }
}
