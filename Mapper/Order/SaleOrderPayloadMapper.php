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

namespace MageTips\Odoo\Mapper\Order;

use MageTips\Odoo\Data\Odoo\OrderLine;
use MageTips\Odoo\Data\Odoo\SaleOrder;
use MageTips\Odoo\System\Config;

/**
 * Turns a sale order into the values Odoo expects for "create".
 *
 * @since 1.0.0
 */
class SaleOrderPayloadMapper
{
    /** The first version that calls the taxes of a line "tax_ids". Before it was "tax_id". */
    private const FIRST_TAX_IDS_VERSION = 19;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Map the sale order.
     *
     * @param SaleOrder $saleOrder
     * @return array
     */
    public function map(SaleOrder $saleOrder): array
    {
        $lines = [];
        foreach ($saleOrder->getOrderLines() as $line) {
            $lines[] = $this->toCommand($line);
        }

        $payload = $saleOrder->getCustomer()->__toArray();
        $payload['client_order_ref'] = $saleOrder->getClientOrderRef();
        $payload['order_line'] = $lines;
        if ($saleOrder->getPricelistId()) {
            $payload['pricelist_id'] = $saleOrder->getPricelistId();
        }

        return $payload;
    }

    /**
     * Wrap a line in Odoo's "create a new related record" command.
     *
     * @param OrderLine $line
     * @return array
     */
    private function toCommand(OrderLine $line): array
    {
        $values = $line->__toArray();
        $extra = (array)($values[OrderLine::EXTRA_VALUES] ?? []);
        unset($values[OrderLine::EXTRA_VALUES]);
        if ($this->config->getOdooVersion() < self::FIRST_TAX_IDS_VERSION) {
            $values['tax_id'] = $values['tax_ids'];
            unset($values['tax_ids']);
        }

        // The connector's own fields win over mapped ones.
        return [0, 0, $values + $extra];
    }
}
