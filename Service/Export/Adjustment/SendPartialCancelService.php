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
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Lowers the Odoo order and its draft payment after a partial cancellation.
 *
 * @since 1.0.0
 */
class SendPartialCancelService
{
    /** @var \MageTips\Odoo\Service\Export\Adjustment\ReduceOrderService */
    private $reduceOrder;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\ReducePaymentService */
    private $reducePayment;

    /**
     * @param ReduceOrderService $reduceOrder
     * @param ReducePaymentService $reducePayment
     */
    public function __construct(
        ReduceOrderService $reduceOrder,
        ReducePaymentService $reducePayment
    ) {
        $this->reduceOrder = $reduceOrder;
        $this->reducePayment = $reducePayment;
    }

    /**
     * Send what is left of the order.
     *
     * @param OrderInterface $order
     * @param array $sale Sale order in Odoo
     * @return Phrase Text for the order history
     */
    public function execute(OrderInterface $order, array $sale): Phrase
    {
        $this->reduceOrder->execute($order, $sale);
        $this->reducePayment->execute($order);

        return __('Cancelled quantities updated in Odoo');
    }
}
