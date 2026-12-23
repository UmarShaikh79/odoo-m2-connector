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
use MageTips\Odoo\Service\Export\Inventory\ResolveLocationService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ResolveLocationService.
 */
class ResolveLocationServiceTest extends TestCase
{
    public function testEmptySettingTakesTheMainWarehouse(): void
    {
        $this->assertSame(8, $this->service('', [['lot_stock_id' => [8, 'WH/Stock']]])->execute());
    }

    public function testNamedLocationIsSearched(): void
    {
        $this->assertSame(12, $this->service('WH/Shop', [12])->execute());
    }

    public function testUnknownNameIsRejected(): void
    {
        $this->expectException(InventoryException::class);

        $this->service('WH/Nope', [])->execute();
    }

    private function service(string $setting, array $answer): ResolveLocationService
    {
        $config = $this->createStub(Config::class);
        $config->method('getOdooLocation')->willReturn($setting);
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturn($answer);

        return new ResolveLocationService($odoo, $config);
    }
}
