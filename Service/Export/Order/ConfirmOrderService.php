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

namespace MageTips\Odoo\Service\Export\Order;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\OrderExportException;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;

/**
 * Turns the Odoo quotation into a confirmed sales order, for the payment methods chosen in the settings.
 *
 * @since 1.0.0
 */
class ConfirmOrderService
{
    private const QUOTATION_STATES = ['draft', 'sent'];
    private const CONFIRMED_STATES = ['sale', 'done'];

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param OdooClient $odoo
     * @param Config $config
     */
    public function __construct(
        OdooClient $odoo,
        Config $config
    ) {
        $this->odoo = $odoo;
        $this->config = $config;
    }

    /**
     * Confirm the order if the settings ask for it.
     *
     * Safe to repeat: an order that is already confirmed or cancelled in Odoo is left alone.
     *
     * @param OrderInterface $order
     * @param int $saleId
     * @return void
     * @throws OrderExportException When Odoo does not confirm the order
     */
    public function execute(OrderInterface $order, int $saleId): void
    {
        if (!$this->isWanted($order)) {
            return;
        }

        $sale = $this->read($saleId);
        if (!in_array($sale['state'], self::QUOTATION_STATES, true)) {
            return;
        }

        // A wrong total is for a person to look at before anything is delivered.
        $difference = abs((float)$sale['amount_total'] - (float)$order->getGrandTotal());
        if ($difference > ExportOrderService::TOTAL_TOLERANCE) {
            return;
        }

        $this->odoo->call('sale.order', 'action_confirm', ['ids' => [$saleId]]);
        if (in_array($this->read($saleId)['state'], self::CONFIRMED_STATES, true)) {
            return;
        }

        throw new OrderExportException(__(
            'Odoo did not confirm order %1. Confirm it in Odoo.',
            $order->getIncrementId()
        ));
    }

    /**
     * Is the payment method of the order one to confirm?
     *
     * @param OrderInterface $order
     * @return bool
     */
    private function isWanted(OrderInterface $order): bool
    {
        $payment = $order->getPayment();
        if (!$payment) {
            return false;
        }

        return in_array((string)$payment->getMethod(), $this->config->getConfirmPaymentMethods(), true);
    }

    /**
     * Read the state and total of the Odoo order.
     *
     * @param int $saleId
     * @return array
     */
    private function read(int $saleId): array
    {
        $sales = $this->odoo->call('sale.order', 'read', [
            'ids' => [$saleId],
            'fields' => ['state', 'amount_total'],
        ]);

        return $sales[0];
    }
}
