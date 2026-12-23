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
use MageTips\Odoo\System\Config;

/**
 * Gets the tender line of an order, if its payment method is one that is sent to Odoo.
 *
 * @since 1.0.0
 */
class TenderLinesMapper
{
    /** @var \MageTips\Odoo\Mapper\Payment\PaymentMapperPool */
    private $pool;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param PaymentMapperPool $pool
     * @param Config $config
     */
    public function __construct(
        PaymentMapperPool $pool,
        Config $config
    ) {
        $this->pool = $pool;
        $this->config = $config;
    }

    /**
     * Map the order.
     *
     * @param OrderInterface $order
     * @return TenderLine|null Null when the method has no journal or there is nothing to pay
     */
    public function map(OrderInterface $order): ?TenderLine
    {
        $payment = $order->getPayment();
        if (!$payment) {
            return null;
        }

        $method = (string)$payment->getMethod();
        if (!isset($this->config->getPaymentJournals()[$method])) {
            return null;
        }

        if ((float)$order->getGrandTotal() <= 0) {
            return null;
        }

        return $this->pool->getByMethod($method)->map($order);
    }
}
