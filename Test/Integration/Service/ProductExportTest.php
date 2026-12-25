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

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Service\Export\Product\ProcessProductExportService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration test: a saved product goes to Odoo with its prices.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class ProductExportTest extends AbstractOdooTestCase
{
    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testSavedProductIsQueuedAndExported(): void
    {
        $products = $this->objectManager->get(ProductRepositoryInterface::class);
        $product = $products->get('simple', true, 0, true);
        $product->setSpecialPrice(5);
        $products->save($product);
        $this->commit($product);
        $id = (int)$product->getId();
        $this->assertContains($id, $this->productPublisher->getPublished());
        $this->odoo->answerFrom('product_export');

        $this->objectManager->get(ProcessProductExportService::class)->execute($id);

        $queue = $this->objectManager->get(ProductQueueRepositoryInterface::class)->getByProductId($id);
        $this->assertSame('success', $queue->getStatus());
        $values = $this->odoo->getCalls('product.product.create')[0]['vals_list'][0];
        $this->assertSame(['simple', 'consu'], [$values['default_code'], $values['type']]);
        $rules = $this->odoo->getCalls('product.pricelist.item.create')[0]['vals_list'];
        $this->assertSame([10.0, 5.0], [$rules[0]['fixed_price'], $rules[1]['fixed_price']]);
        $this->assertSame([[70]], array_column($this->odoo->getCalls('product.pricelist.item.unlink'), 'ids'));
        $this->assertGreaterThan(0, $this->countRows('magetips_odoo_payload_log'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testAnExistingProductGetsItsName(): void
    {
        $values = $this->exportExisting([]);

        // No price here: the test shop and the fake Odoo company use different currencies.
        $this->assertSame(['name', 'default_code', 'weight'], array_keys($values));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testAVariantKeepsTheNameAndPriceOfItsTemplate(): void
    {
        $values = $this->exportExisting([7, 8]);

        $this->assertSame(['default_code', 'weight'], array_keys($values));
    }

    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testQueueTakesAProductOnceAndKeepsALaterChange(): void
    {
        $queue = $this->objectManager->get(ProductQueueRepositoryInterface::class);
        $queue->register(1, 'simple');

        $this->assertTrue($queue->claim(1, 10));
        $this->assertFalse($queue->claim(1, 10));
        // Saved again while it is being exported: the old result must not hide the change.
        $queue->register(1, 'simple');
        $queue->finish(1, 'success');
        $this->assertSame('pending', $queue->getByProductId(1)->getStatus());

        $queue->claim(1, 10);
        $queue->finish(1, 'retry', 'down', 3600);
        $this->assertFalse($queue->claim(1, 10));
        $this->assertSame([], $queue->getDueIds(10, 5));
    }

    #[DataFixture('Magento/Catalog/_files/product_simple.php')]
    public function testNothingIsQueuedWhileTheSettingIsOff(): void
    {
        $products = $this->objectManager->get(ProductRepositoryInterface::class);
        $product = $products->get('simple', true, 0, true);
        $products->save($product);
        $this->commit($product);

        $this->assertSame([], $this->productPublisher->getPublished());
    }

    /**
     * Export a product that Odoo already has and return what was written to it.
     *
     * @param int[] $variantValueIds Empty unless the Odoo product is a variant
     * @return array
     */
    private function exportExisting(array $variantValueIds): array
    {
        $products = $this->objectManager->get(ProductRepositoryInterface::class);
        $product = $products->get('simple', true, 0, true);
        $products->save($product);
        $this->commit($product);
        $this->odoo->answerFrom('product_export');
        $this->odoo->answer('product.product.search_read', [
            ['id' => 41, 'product_template_attribute_value_ids' => $variantValueIds],
        ]);

        $this->objectManager->get(ProcessProductExportService::class)->execute((int)$product->getId());

        $this->assertSame([], $this->odoo->getCalls('product.product.create'));

        return $this->odoo->getCalls('product.product.write')[0]['vals'];
    }

    /**
     * The test transaction never commits, so send the event Magento sends after a committed save.
     *
     * @param ProductInterface $product
     * @return void
     */
    private function commit(ProductInterface $product): void
    {
        $events = $this->objectManager->get(ManagerInterface::class);
        $events->dispatch('catalog_product_save_commit_after', ['product' => $product]);
    }
}
