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

use MageTips\Odoo\Exception\OrderNotInOdooException;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds the Odoo order of a Magento order number.
 *
 * @since 1.0.0
 */
class FindSaleOrderService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(
        OdooClient $odoo
    ) {
        $this->odoo = $odoo;
    }

    /**
     * Read the order.
     *
     * @param string $incrementId
     * @return array
     * @throws OrderNotInOdooException
     */
    public function execute(string $incrementId): array
    {
        $orders = $this->odoo->call('sale.order', 'search_read', [
            'domain' => [['client_order_ref', '=', $incrementId], ['state', '!=', 'cancel']],
            'fields' => ['name', 'partner_id', 'partner_invoice_id', 'picking_ids'],
            'limit' => 1,
        ]);
        if (empty($orders)) {
            throw new OrderNotInOdooException(__('Order %1 is not in Odoo', $incrementId));
        }

        return $orders[0];
    }
}
