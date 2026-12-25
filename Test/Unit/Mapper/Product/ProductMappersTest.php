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

namespace MageTips\Odoo\Test\Unit\Mapper\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use MageTips\Odoo\Mapper\Product\DateRangeMapper;
use MageTips\Odoo\Mapper\Product\ProductPayloadMapper;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ProductPayloadMapper and DateRangeMapper.
 */
class ProductMappersTest extends TestCase
{
    #[DataProvider('types')]
    public function testTypeFieldsPerVersion(int $version, string $type, array $expected): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn($version);
        $product = $this->createStub(Product::class);
        $product->method('getTypeId')->willReturn($type);

        $this->assertSame($expected, (new ProductPayloadMapper($config))->mapType($product));
    }

    public static function types(): array
    {
        return [
            [17, 'simple', ['detailed_type' => 'product']],
            [17, 'virtual', ['detailed_type' => 'service']],
            [19, 'simple', ['type' => 'consu', 'is_storable' => true]],
            [20, 'virtual', ['type' => 'service']],
        ];
    }

    public function testAVariantGetsItsOwnFieldsOnly(): void
    {
        $mapper = new ProductPayloadMapper($this->createStub(Config::class));
        $values = ['name' => 'Shirt Red', 'default_code' => 'SH-R', 'weight' => 1.0, 'list_price' => 9.0,
            'barcode' => '40', 'description' => 'Red'];

        $this->assertSame(['default_code' => 'SH-R', 'weight' => 1.0, 'barcode' => '40'], $mapper->mapVariant($values));
    }

    public function testPriceIsLeftOutWhenThereIsNone(): void
    {
        $product = $this->createStub(Product::class);
        $mapper = new ProductPayloadMapper($this->createStub(Config::class));

        $this->assertArrayNotHasKey('list_price', $mapper->map($product, null));
        $this->assertSame(3.5, $mapper->map($product, 3.5)['list_price']);
    }

    public function testStoreDaysBecomeUtcTimes(): void
    {
        $timezone = $this->createStub(TimezoneInterface::class);
        $timezone->method('getConfigTimezone')->willReturn('Europe/Berlin');
        $mapper = new DateRangeMapper($timezone);

        $this->assertSame('2025-12-31 23:00:00', $mapper->map('2026-01-01 00:00:00', 1, false));
        $this->assertSame('2026-07-01 21:59:59', $mapper->map('2026-07-01', 1, true));
        $this->assertNull($mapper->map(null, 1, true));
    }
}
