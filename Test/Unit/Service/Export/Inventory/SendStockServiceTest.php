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

namespace MageTips\Odoo\Test\Unit\Service\Export\Inventory;

use MageTips\Odoo\Exception\InventoryException;
use MageTips\Odoo\Service\Export\Inventory\SendStockService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: SendStockService.
 */
class SendStockServiceTest extends TestCase
{
    /** @var string[] */
    private array $calls = [];

    public function testExistingQuantIsCounted(): void
    {
        $this->service(['search' => [4], 'read' => [['quantity' => 7.0]]])->execute('A', 7.0, 8);

        $this->assertSame(['search', 'search', 'write', 'action_apply_inventory', 'read'], $this->calls);
    }

    public function testMissingQuantIsCreated(): void
    {
        $answers = ['search' => [4], 'search.quant' => [], 'create' => [5], 'read' => [['quantity' => 7.0]]];

        $this->service($answers)->execute('A', 7.0, 8);

        $this->assertContains('create', $this->calls);
    }

    public function testUnknownSkuIsReported(): void
    {
        $this->expectException(InventoryException::class);

        $this->service(['search' => []])->execute('A', 1.0, 8);
    }

    public function testQuantityThatWasNotAppliedIsReported(): void
    {
        $this->expectException(InventoryException::class);

        $this->service(['search' => [4], 'read' => [['quantity' => 3.0]]])->execute('A', 7.0, 8);
    }

    private function service(array $answers): SendStockService
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(function (string $model, string $method) use ($answers): mixed {
            $this->calls[] = $method;
            $key = $model === 'stock.quant' && $method === 'search' ? 'search.quant' : $method;

            return $answers[$key] ?? $answers[$method] ?? true;
        });

        return new SendStockService($odoo, $this->createStub(StorePayloadService::class));
    }
}
