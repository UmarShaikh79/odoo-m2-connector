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

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use MageTips\Odoo\Data\Product\CategoryPath;
use MageTips\Odoo\Data\Product\CategoryPathFactory;
use MageTips\Odoo\Mapper\Product\CategoryPathMapper;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: CategoryPathMapper.
 */
class CategoryPathMapperTest extends TestCase
{
    public function testTheDeepestCategoryIsTakenWithItsParentsAndWithoutTheRoot(): void
    {
        $this->assertSame(['Furniture', 'Sofas'], $this->map([3, 9]));
    }

    public function testAProductWithoutCategoryHasNoNames(): void
    {
        $this->assertSame([], $this->map([]));
    }

    private function map(array $categoryIds): array
    {
        $categories = [
            3 => $this->category(2, '1/2/3', 'Furniture'),
            9 => $this->category(3, '1/2/3/9', 'Sofas'),
        ];
        $repository = $this->createStub(CategoryRepositoryInterface::class);
        $repository->method('get')->willReturnCallback(static fn (int $id) => $categories[$id]);
        $factory = $this->createStub(CategoryPathFactory::class);
        $factory->method('create')->willReturn(new CategoryPath());
        $product = $this->createStub(Product::class);
        $product->method('getCategoryIds')->willReturn($categoryIds);

        return (new CategoryPathMapper($repository, $factory))->map($product)->getNames() ?? [];
    }

    private function category(int $level, string $path, string $name): Category
    {
        $category = $this->createStub(Category::class);
        $category->method('getLevel')->willReturn($level);
        $category->method('getPath')->willReturn($path);
        $category->method('getName')->willReturn($name);

        return $category;
    }
}
