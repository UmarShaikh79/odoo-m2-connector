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

use Magento\Catalog\Model\Product;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Data\Product\Variant;
use MageTips\Odoo\Exception\ProductException;
use MageTips\Odoo\Service\Export\Product\Configurable\CheckVariantOptionsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: CheckVariantOptionsService. The variant in Odoo is "Red" (value 30).
 */
class CheckVariantOptionsServiceTest extends TestCase
{
    /** @var array[] */
    private array $written = [];

    public function testTheSameOptionIsLeftAlone(): void
    {
        $this->check('Red', ['Red', 'Blue'], 1);

        $this->assertSame([], $this->written);
    }

    public function testARenamedOptionIsRenamedInOdoo(): void
    {
        $this->check('Crimson', ['Crimson', 'Blue'], 1);

        $this->assertSame([['ids' => [30], 'vals' => ['name' => 'Crimson']]], $this->written);
    }

    public function testAnotherOptionForTheChildIsReported(): void
    {
        $this->expectException(ProductException::class);

        $this->check('Blue', ['Red', 'Blue'], 1);
    }

    public function testAValueThatOtherProductsUseIsNotRenamed(): void
    {
        $this->expectException(ProductException::class);

        $this->check('Crimson', ['Crimson'], 2);
    }

    public function testTwoValuesAreNotRenamedToOneName(): void
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            function (string $model, string $method, array $payload) {
                if ($method === 'write') {
                    $this->written[] = $payload;
                }

                return match ($model . '.' . $method) {
                    'product.product.read' => [
                        ['id' => 7, 'product_template_attribute_value_ids' => [61]],
                        ['id' => 8, 'product_template_attribute_value_ids' => [62]],
                    ],
                    'product.template.attribute.value.read' => [
                        ['id' => 61, 'attribute_id' => [5, 'Colour'], 'product_attribute_value_id' => [30, 'Navy'],
                            'name' => 'Navy'],
                        ['id' => 62, 'attribute_id' => [5, 'Colour'], 'product_attribute_value_id' => [31, 'Dark'],
                            'name' => 'Dark'],
                    ],
                    'product.template.attribute.line.search' => [1],
                    'product.attribute.value.read' => [['id' => 30, 'attribute_id' => [5, 'Colour']]],
                    default => [],
                };
            }
        );
        $variants = [];
        foreach (['navy', 'dark'] as $sku) {
            $product = $this->createStub(Product::class);
            $product->method('getSku')->willReturn($sku);
            $variants[] = new Variant(['product' => $product, 'options' => ['Colour' => 'Blue']]);
        }
        $configurable = new Configurable(['variants' => $variants, 'all_options' => ['Colour' => ['Blue']]]);

        try {
            (new CheckVariantOptionsService($odoo))->execute($configurable, ['navy' => 7, 'dark' => 8]);
            $this->fail('Two values got one name');
        } catch (ProductException $e) {
            $this->assertSame([], $this->written);
        }
    }

    private function check(string $option, array $allOptions, int $templatesUsingTheValue): void
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            function (string $model, string $method, array $payload) use ($templatesUsingTheValue) {
                if ($method === 'write') {
                    $this->written[] = $payload;

                    return true;
                }

                return match ($model . '.' . $method) {
                    'product.product.read' => [['id' => 7, 'product_template_attribute_value_ids' => [61]]],
                    'product.template.attribute.value.read' => [[
                        'id' => 61,
                        'attribute_id' => [5, 'Colour'],
                        'product_attribute_value_id' => [30, 'Red'],
                        'name' => 'Red',
                    ]],
                    'product.template.attribute.line.search' => range(1, $templatesUsingTheValue),
                    'product.attribute.value.read' => [['id' => 30, 'attribute_id' => [5, 'Colour']]],
                    default => [],
                };
            }
        );
        $product = $this->createStub(Product::class);
        $product->method('getSku')->willReturn('shirt-red');
        $configurable = new Configurable([
            'variants' => [new Variant(['product' => $product, 'options' => ['Colour' => $option]])],
            'all_options' => ['Colour' => $allOptions],
        ]);

        (new CheckVariantOptionsService($odoo))->execute($configurable, ['shirt-red' => 7]);
    }
}
