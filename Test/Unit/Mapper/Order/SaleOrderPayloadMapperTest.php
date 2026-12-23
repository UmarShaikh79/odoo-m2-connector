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

namespace MageTips\Odoo\Test\Unit\Mapper\Order;

use MageTips\Odoo\Data\Odoo\CustomerIds;
use MageTips\Odoo\Data\Odoo\OrderLine;
use MageTips\Odoo\Data\Odoo\SaleOrder;
use MageTips\Odoo\Mapper\Order\SaleOrderPayloadMapper;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: SaleOrderPayloadMapper.
 */
class SaleOrderPayloadMapperTest extends TestCase
{
    #[DataProvider('versions')]
    public function testPayloadHasTheOdooFieldNames(int $version, string $taxField): void
    {
        $customer = new CustomerIds();
        $customer->setPartnerId(1);
        $customer->setInvoiceId(2);
        $customer->setShippingId(3);
        $line = new OrderLine();
        $line->setProductId(9);
        $line->setName('Helmet');
        $line->setQuantity(2.0);
        $line->setPriceUnit(10.5);
        $line->setTaxIds([[6, 0, [4]]]);
        $saleOrder = new SaleOrder();
        $saleOrder->setCustomer($customer);
        $saleOrder->setClientOrderRef('000000001');
        $saleOrder->setOrderLines([$line]);

        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn($version);

        $this->assertSame([
            'partner_id' => 1,
            'partner_invoice_id' => 2,
            'partner_shipping_id' => 3,
            'client_order_ref' => '000000001',
            'order_line' => [[0, 0, [
                'product_id' => 9,
                'name' => 'Helmet',
                'product_uom_qty' => 2.0,
                'price_unit' => 10.5,
                $taxField => [[6, 0, [4]]],
            ]]],
        ], (new SaleOrderPayloadMapper($config))->map($saleOrder));
    }

    public function testMappedLineValuesCannotReplaceTheConnectorsOwn(): void
    {
        $line = new OrderLine();
        $line->setProductId(9);
        $line->setTaxIds([]);
        $line->setExtraValues(['x_note' => 'hello', 'product_id' => 1]);
        $saleOrder = new SaleOrder();
        $saleOrder->setCustomer(new CustomerIds());
        $saleOrder->setOrderLines([$line]);
        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn(19);

        $values = (new SaleOrderPayloadMapper($config))->map($saleOrder)['order_line'][0][2];

        $this->assertSame([9, 'hello'], [$values['product_id'], $values['x_note']]);
        $this->assertArrayNotHasKey('extra_values', $values);
    }

    public static function versions(): array
    {
        return [[17, 'tax_id'], [18, 'tax_id'], [19, 'tax_ids'], [20, 'tax_ids']];
    }
}
