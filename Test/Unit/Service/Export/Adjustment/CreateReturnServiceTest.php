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

namespace MageTips\Odoo\Test\Unit\Service\Export\Adjustment;

use MageTips\Odoo\Service\Export\Adjustment\CreateReturnService;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

class CreateReturnServiceTest extends TestCase
{
    /** @var array|null */
    private ?array $created = null;

    public function testReturnsOnlyWhatWasDeliveredAndNotYetReturned(): void
    {
        $this->service(1.0)->execute('CM1', ['name' => 'S1', 'picking_ids' => [4]], ['SKU-1' => 5]);

        $move = $this->created['move_ids'][0][2];
        $this->assertSame(1.0, $move['product_uom_qty']);
        $this->assertSame(20, $move['location_id']);
        $this->assertSame(10, $move['location_dest_id']);
        $this->assertArrayNotHasKey('name', $move);
    }

    public function testNothingIsCreatedWhenEverythingWasReturned(): void
    {
        $this->service(2.0)->execute('CM1', ['name' => 'S1', 'picking_ids' => [4]], ['SKU-1' => 1]);

        $this->assertNull($this->created);
    }

    public function testNothingIsCreatedForAnUndeliveredOrder(): void
    {
        $this->service(0.0)->execute('CM1', ['name' => 'S1', 'picking_ids' => []], ['SKU-1' => 1]);

        $this->assertNull($this->created);
    }

    private function service(float $alreadyReturned): CreateReturnService
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            function (string $model, string $method, array $data) use ($alreadyReturned) {
                if ($model === 'stock.picking' && $method === 'search_read') {
                    return [['id' => 4, 'partner_id' => [3, 'x'], 'picking_type_id' => [2, 'x']]];
                }

                if ($model === 'stock.move' && $data['fields'][0] === 'product_id') {
                    return [[
                        'id' => 7,
                        'product_id' => [42, 'x'],
                        'quantity' => 2.0,
                        'location_id' => [10, 'x'],
                        'location_dest_id' => [20, 'x'],
                    ]];
                }

                if ($model === 'stock.move') {
                    return [['origin_returned_move_id' => [7, 'x'], 'product_uom_qty' => $alreadyReturned]];
                }

                if ($method === 'create') {
                    $this->created = $data['vals_list'][0];
                    return [99];
                }

                return [];
            }
        );
        $products = $this->createStub(GetProductIdService::class);
        $products->method('execute')->willReturn(42);
        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn(19);

        return new CreateReturnService($odoo, $products, $this->createStub(StorePayloadService::class), $config);
    }
}
