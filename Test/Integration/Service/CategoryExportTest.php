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

namespace MageTips\Odoo\Test\Integration\Service;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Service\Export\Product\ProcessProductExportService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration test: a new product gets its Magento category in Odoo.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class CategoryExportTest extends AbstractOdooTestCase
{
    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/category_export', '1', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/category_tree.php')]
    #[DataFixture('Magento/Catalog/_files/second_product_simple.php')]
    public function testTheDeepestCategoryIsCopiedUnderMagento(): void
    {
        $products = $this->objectManager->get(ProductRepositoryInterface::class);
        $product = $products->get('simple2', true, 0, true);
        $product->setCategoryIds([400, 402]);
        $products->save($product);
        $this->odoo->answerFrom('product_export');
        $next = 80;
        $this->odoo->answer('product.category.create', function () use (&$next) {
            return [++$next];
        });
        $id = (int)$product->getId();
        $this->objectManager->get(ProductQueueRepositoryInterface::class)->register($id, 'simple2');

        $this->objectManager->get(ProcessProductExportService::class)->execute($id);

        $created = array_map(
            static fn (array $call) => $call['vals_list'][0],
            $this->odoo->getCalls('product.category.create')
        );
        $this->assertSame(
            ['Magento', 'Category 1', 'Category 1.1', 'Category 1.1.1'],
            array_column($created, 'name')
        );
        $this->assertSame([false, 81, 82, 83], array_column($created, 'parent_id'));
        $this->assertSame(84, $this->odoo->getCalls('product.product.create')[0]['vals_list'][0]['categ_id']);
    }
}
