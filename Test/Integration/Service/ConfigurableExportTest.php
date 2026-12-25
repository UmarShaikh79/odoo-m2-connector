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
 * Integration test: a configurable product goes to Odoo as one product with variants.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class ConfigurableExportTest extends AbstractOdooTestCase
{
    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->odoo->answerFrom('product_export');
        $this->odoo->answer('product.attribute.create', [5]);
        $values = 50;
        $this->odoo->answer('product.attribute.value.create', function () use (&$values) {
            return [++$values];
        });
        $this->odoo->answer('product.template.create', [90]);
        $this->odoo->answer('product.template.attribute.value.search_read', [
            ['id' => 61, 'product_attribute_value_id' => [51, 'Option 1']],
            ['id' => 62, 'product_attribute_value_id' => [52, 'Option 2']],
        ]);
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/configurable_export', '1', 'store', 'default')]
    #[DataFixture('Magento/ConfigurableProduct/_files/product_configurable.php')]
    public function testTheParentBecomesOneProductWithAVariantPerChild(): void
    {
        $this->export('configurable');

        $template = $this->odoo->getCalls('product.template.create')[0]['vals_list'][0];
        $this->assertSame(
            [[0, 0, ['attribute_id' => 5, 'value_ids' => [[6, 0, [51, 52]]]]]],
            $template['attribute_line_ids']
        );
        $this->assertSame('consu', $template['type']);
        $variants = array_map(
            static fn (array $call) => $call['vals_list'][0],
            $this->odoo->getCalls('product.product.create')
        );
        $this->assertSame(['simple_10', 'simple_20'], array_column($variants, 'default_code'));
        $this->assertSame(
            [[[6, 0, [61]]], [[6, 0, [62]]]],
            array_column($variants, 'product_template_attribute_value_ids')
        );
        $this->assertArrayNotHasKey('name', $variants[0]);
        $this->assertCount(2, $this->odoo->getCalls('product.pricelist.item.create'));
        $row = $this->getRow('configurable');
        $this->assertSame(['success', 90], [$row->getStatus(), $row->getOdooTemplateId()]);
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/configurable_export', '1', 'store', 'default')]
    #[DataFixture('Magento/ConfigurableProduct/_files/product_configurable.php')]
    public function testAChildIsExportedWithItsParent(): void
    {
        $this->export('simple_10');

        $this->assertSame([], $this->odoo->getCalls('product.product.create'));
        $this->assertContains($this->getId('configurable'), $this->productPublisher->getPublished());
        $this->assertSame('pending', $this->getRow('configurable')->getStatus());
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/configurable_export', '1', 'store', 'default')]
    #[DataFixture('Magento/ConfigurableProduct/_files/product_configurable.php')]
    public function testAChildThatIsAlreadyASeparateProductStaysOne(): void
    {
        $this->odoo->answer('product.product.search_read', static function (array $payload) {
            $skus = (array)$payload['domain'][0][2];
            if (!in_array('simple_10', $skus, true)) {
                return [];
            }

            return [[
                'id' => 7,
                'default_code' => 'simple_10',
                'product_tmpl_id' => [3, 'Old'],
                'product_template_attribute_value_ids' => [],
            ]];
        });

        $this->export('configurable');

        $this->assertSame([7], $this->odoo->getCalls('product.product.write')[0]['ids']);
        $created = $this->odoo->getCalls('product.product.create');
        $this->assertCount(1, $created);
        $this->assertSame('simple_20', $created[0]['vals_list'][0]['default_code']);
        $this->assertStringContainsString('simple_10', $this->getNote('configurable'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/product_export', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/configurable_export', '1', 'store', 'default')]
    #[DataFixture('Magento/ConfigurableProduct/_files/product_configurable.php')]
    public function testASavedIdOfAnUnrelatedProductIsNotWrittenTo(): void
    {
        // Same attribute, but no child's SKU and another name.
        $line = ['id' => 1, 'attribute_id' => [5, 'Test Configurable']];
        $this->odoo->answer('product.template.attribute.line.search_read', [$line]);
        $id = $this->getId('configurable');
        $queue = $this->objectManager->get(ProductQueueRepositoryInterface::class);
        $queue->register($id, 'configurable');
        $queue->saveOdooTemplateId($id, 33);

        $this->export('configurable');

        $this->assertSame([], $this->odoo->getCalls('product.template.write'));
        $this->assertSame(90, $this->getRow('configurable')->getOdooTemplateId());
    }

    private function getNote(string $sku): string
    {
        $resource = $this->objectManager->get(\Magento\Framework\App\ResourceConnection::class);
        $db = $resource->getConnection();
        $select = $db->select()->from($resource->getTableName('magetips_odoo_product_queue'), 'last_error')
            ->where('product_id = ?', $this->getId($sku));

        return (string)$db->fetchOne($select);
    }

    private function export(string $sku): void
    {
        $id = $this->getId($sku);
        $this->objectManager->get(ProductQueueRepositoryInterface::class)->register($id, $sku);
        $this->objectManager->get(ProcessProductExportService::class)->execute($id);
    }

    private function getId(string $sku): int
    {
        return (int)$this->objectManager->get(ProductRepositoryInterface::class)->get($sku)->getId();
    }

    private function getRow(string $sku): \MageTips\Odoo\Api\Data\ProductQueueInterface
    {
        return $this->objectManager->get(ProductQueueRepositoryInterface::class)->getByProductId($this->getId($sku));
    }
}
