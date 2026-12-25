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

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable as ConfigurableType;
use Magento\Eav\Model\Entity\Attribute\Source\Table;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Data\Product\ConfigurableFactory;
use MageTips\Odoo\Mapper\Product\ConfigurableMapper;
use MageTips\Odoo\Data\Product\VariantFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: ConfigurableMapper.
 */
class ConfigurableMapperTest extends TestCase
{
    public function testAttributesWithTheSameLabelStayApart(): void
    {
        $source = $this->createStub(Table::class);
        $source->method('getAllOptions')->willReturn([['value' => 1, 'label' => 'S']]);
        $attribute = $this->createStub(Attribute::class);
        $attribute->method('getSource')->willReturn($source);
        $resource = $this->createStub(ProductResource::class);
        $resource->method('getAttribute')->willReturn($attribute);
        $type = $this->createStub(ConfigurableType::class);
        $type->method('getChildrenIds')->willReturn([]);
        $type->method('getConfigurableAttributes')->willReturn(
            [$this->configurableAttribute('size'), $this->configurableAttribute('size_eu')]
        );
        $parent = $this->createStub(Product::class);
        $parent->method('getTypeInstance')->willReturn($type);
        $parent->method('getResource')->willReturn($resource);
        $factory = $this->createStub(ConfigurableFactory::class);
        $factory->method('create')->willReturn(new Configurable());
        $mapper = new ConfigurableMapper(
            $this->createStub(ProductRepositoryInterface::class),
            $factory,
            $this->createStub(VariantFactory::class),
            $this->createStub(LoggerInterface::class)
        );

        $configurable = $mapper->map($parent);

        $this->assertSame(['Size (size)', 'Size (size_eu)'], $configurable->getAttributeLabels());
        $this->assertSame(['S'], $configurable->getAllOptions()['Size (size_eu)']);
    }

    private function configurableAttribute(string $code): object
    {
        // The label getter of an attribute is a magic method, so plain objects stand in for both classes.
        $productAttribute = new class ($code) {
            public function __construct(private string $code)
            {
            }

            public function getAttributeCode(): string
            {
                return $this->code;
            }

            public function getFrontendLabel(): string
            {
                return 'Size';
            }
        };

        return new class ($productAttribute) {
            public function __construct(private object $attribute)
            {
            }

            public function getProductAttribute(): object
            {
                return $this->attribute;
            }
        };
    }
}
