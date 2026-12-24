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

use MageTips\Odoo\Exception\OrderCancelException;
use MageTips\Odoo\Service\Export\Payment\CancelPaymentService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Cancels the Odoo order that belongs to a Magento order number.
 *
 * @since 1.0.0
 */
class CancelOrderService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \MageTips\Odoo\Service\Export\Payment\CancelPaymentService */
    private $cancelPayment;

    /**
     * @param OdooClient $odoo
     * @param StorePayloadService $storePayload
     * @param CancelPaymentService $cancelPayment
     */
    public function __construct(
        OdooClient $odoo,
        StorePayloadService $storePayload,
        CancelPaymentService $cancelPayment
    ) {
        $this->odoo = $odoo;
        $this->storePayload = $storePayload;
        $this->cancelPayment = $cancelPayment;
    }

    /**
     * Cancel the order, unless Odoo has already delivered it.
     *
     * @param string $incrementId
     * @return int Number of Odoo orders cancelled
     * @throws OrderCancelException
     */
    public function execute(string $incrementId): int
    {
        $orders = $this->odoo->call('sale.order', 'search_read', [
            'domain' => [['client_order_ref', '=', $incrementId], ['state', '!=', 'cancel']],
            'fields' => ['name', 'picking_ids'],
        ]);
        if (!empty($orders)) {
            $this->storePayload->execute('export', 'cancel', $incrementId, 'sale.order', [
                'client_order_ref' => $incrementId,
                'state' => 'cancel',
            ]);
        }

        foreach ($orders as $order) {
            $this->assertNotDelivered($order);
            $this->cancel($order);
        }

        // After the orders: a delivered order stops above and keeps its payment.
        $this->cancelPayment->execute($incrementId);

        return count($orders);
    }

    /**
     * A delivered order has to be handled as a return.
     *
     * @param array $order
     * @return void
     * @throws OrderCancelException
     */
    private function assertNotDelivered(array $order): void
    {
        if (empty($order['picking_ids'])) {
            return;
        }

        $delivered = $this->odoo->call('stock.picking', 'search', [
            'domain' => [['id', 'in', $order['picking_ids']], ['state', '=', 'done']],
            'limit' => 1,
        ]);
        if (empty($delivered)) {
            return;
        }

        throw new OrderCancelException(__(
            'Cannot cancel %1: Odoo has already delivered it. Handle this as a return.',
            $order['name']
        ));
    }

    /**
     * Cancel one Odoo order and check that it worked.
     *
     * @param array $order
     * @return void
     * @throws OrderCancelException
     */
    private function cancel(array $order): void
    {
        $ids = [(int)$order['id']];
        // Without the context, Odoo 17 opens a "really cancel?" dialog for a confirmed order instead of cancelling.
        $context = ['disable_cancel_warning' => true];
        $this->odoo->call('sale.order', 'action_cancel', ['ids' => $ids, 'context' => $context]);

        $after = $this->odoo->call('sale.order', 'read', ['ids' => $ids, 'fields' => ['state']]);
        $state = $after[0]['state'] ?? '';
        if ($state === 'cancel') {
            return;
        }

        throw new OrderCancelException(__('Odoo did not cancel %1. Cancel it in Odoo.', $order['name']));
    }
}
