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

namespace MageTips\Odoo\Test\Unit\Service\Export\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\Lock\LockManagerInterface;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Data\Product\CategoryPath;
use MageTips\Odoo\Mapper\Product\CategoryPathMapper;
use MageTips\Odoo\Service\Export\Product\GetCategoryValuesService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: GetCategoryValuesService.
 */
class GetCategoryValuesServiceTest extends TestCase
{
    public function testOdooIsNotAskedWhileTheSettingIsOff(): void
    {
        $odoo = $this->createMock(OdooClient::class);
        $odoo->expects($this->never())->method('call');

        $this->assertSame([], $this->service(false, $odoo)->execute($this->createStub(Product::class)));
    }

    public function testOnlyTheMissingLevelsAreCreated(): void
    {
        $created = [];
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            static function (string $model, string $method, array $payload) use (&$created) {
                if ($method === 'create') {
                    $created[] = $payload['vals_list'][0];

                    return [20];
                }

                // Only "Magento" exists already.
                return $payload['domain'][0][2] === 'Magento' ? [4] : [];
            }
        );

        $values = $this->service(true, $odoo)->execute($this->createStub(Product::class));

        $this->assertSame(['categ_id' => 20], $values);
        $this->assertSame([['name' => 'Furniture', 'parent_id' => 4]], $created);
    }

    private function service(bool $enabled, OdooClient $odoo): GetCategoryValuesService
    {
        $config = $this->createStub(Config::class);
        $config->method('isCategoryExportEnabled')->willReturn($enabled);
        $mapper = $this->createStub(CategoryPathMapper::class);
        $mapper->method('map')->willReturn(new CategoryPath(['names' => ['Furniture']]));

        return new GetCategoryValuesService($config, $mapper, $this->lock(), $odoo);
    }

    private function lock(): LockService
    {
        $manager = $this->createStub(LockManagerInterface::class);
        $manager->method('lock')->willReturn(true);

        return new LockService($manager);
    }
}
