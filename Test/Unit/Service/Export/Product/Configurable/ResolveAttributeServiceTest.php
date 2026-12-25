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

namespace MageTips\Odoo\Test\Unit\Service\Export\Product\Configurable;

use Magento\Framework\Lock\LockManagerInterface;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Data\Product\OdooAttribute;
use MageTips\Odoo\Data\Product\OdooAttributeFactory;
use MageTips\Odoo\Data\Product\Variant;
use MageTips\Odoo\Service\Export\Product\Configurable\ResolveAttributeService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ResolveAttributeService.
 */
class ResolveAttributeServiceTest extends TestCase
{
    public function testAnAttributeOfTheMerchantWithAllCombinationsIsNotUsed(): void
    {
        $created = [];
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            static function (string $model, string $method, array $payload) use (&$created) {
                if ($method === 'create') {
                    $created[] = $payload['vals_list'][0];

                    return [9];
                }

                // Only a search without "create_variant" finds the merchant's attribute.
                return $payload['domain'] === [['name', '=', 'Colour']] ? [3] : [];
            }
        );
        $factory = $this->createStub(OdooAttributeFactory::class);
        $factory->method('create')->willReturn(new OdooAttribute());
        $configurable = new Configurable([
            'attribute_labels' => ['Colour'],
            'variants' => [new Variant(['options' => ['Colour' => 'Red']])],
        ]);

        $attributes = (new ResolveAttributeService($this->lock(), $odoo, $factory))->execute($configurable);

        $this->assertSame(['name' => 'Colour (Magento)', 'create_variant' => 'dynamic'], $created[0]);
        $this->assertSame(['attribute_id' => 9, 'name' => 'Red'], $created[1]);
        $this->assertSame(['Red' => 9], $attributes['Colour']->getValueIds());
    }

    private function lock(): LockService
    {
        $manager = $this->createStub(LockManagerInterface::class);
        $manager->method('lock')->willReturn(true);

        return new LockService($manager);
    }
}
