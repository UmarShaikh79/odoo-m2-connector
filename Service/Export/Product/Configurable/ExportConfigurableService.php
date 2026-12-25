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

namespace MageTips\Odoo\Service\Export\Product\Configurable;

use Magento\Catalog\Model\Product;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Data\Product\Variant;
use MageTips\Odoo\Mapper\Product\ConfigurableMapper;
use MageTips\Odoo\Service\Export\Price\ExportPricesService;
use MageTips\Odoo\Service\Export\Product\ExportProductService;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Sends a configurable product to Odoo as one product with variants.
 *
 * @since 1.0.0
 */
class ExportConfigurableService
{
    /** @var OdooClient */
    private $odoo;

    /** @var FindParentService */
    private $findParent;

    /** @var ConfigurableMapper */
    private $mapper;

    /** @var ResolveAttributeService */
    private $resolveAttribute;

    /** @var SyncTemplateService */
    private $syncTemplate;

    /** @var SyncVariantService */
    private $syncVariant;

    /** @var ExportProductService */
    private $exportProduct;

    /** @var ExportPricesService */
    private $exportPrices;

    /** @var ProductQueueRepositoryInterface */
    private $queue;

    /**
     * @param OdooClient $odoo
     * @param ConfigurableMapper $mapper
     * @param FindParentService $findParent
     * @param ResolveAttributeService $resolveAttribute
     * @param SyncTemplateService $syncTemplate
     * @param SyncVariantService $syncVariant
     * @param ExportProductService $exportProduct
     * @param ExportPricesService $exportPrices
     * @param ProductQueueRepositoryInterface $queue
     */
    public function __construct(
        OdooClient $odoo,
        ConfigurableMapper $mapper,
        FindParentService $findParent,
        ResolveAttributeService $resolveAttribute,
        SyncTemplateService $syncTemplate,
        SyncVariantService $syncVariant,
        ExportProductService $exportProduct,
        ExportPricesService $exportPrices,
        ProductQueueRepositoryInterface $queue
    ) {
        $this->odoo = $odoo;
        $this->mapper = $mapper;
        $this->findParent = $findParent;
        $this->resolveAttribute = $resolveAttribute;
        $this->syncTemplate = $syncTemplate;
        $this->syncVariant = $syncVariant;
        $this->exportProduct = $exportProduct;
        $this->exportPrices = $exportPrices;
        $this->queue = $queue;
    }

    /**
     * Write the product, its variants and their prices.
     *
     * A child that is already another product in Odoo stays one: it cannot be moved, so it is updated on its own.
     *
     * @param Product $parent
     * @return string[] SKUs that stayed separate products
     */
    public function execute(Product $parent): array
    {
        $configurable = $this->mapper->map($parent);
        if (!$configurable->getVariants()) {
            return [];
        }

        $found = $this->findBySku($configurable->getVariants());
        $templateId = $this->getTemplateId((int)$parent->getId(), $configurable, $found);
        $own = [];
        $separate = [];
        $knownIds = [];
        foreach ($configurable->getVariants() as $variant) {
            $sku = (string)$variant->getProduct()->getSku();
            $row = $found[$sku] ?? null;
            if ($row && (int)$row['product_tmpl_id'][0] !== $templateId) {
                $separate[$sku] = $variant->getProduct();
                continue;
            }

            $own[] = $variant;
            if ($row) {
                $knownIds[$sku] = (int)$row['id'];
            }
        }

        foreach ($separate as $child) {
            $this->exportSeparately($child);
        }

        if (!$own) {
            return array_keys($separate);
        }

        $configurable->setVariants($own);
        $attributes = $this->resolveAttribute->execute($configurable);
        $templateId = $this->syncTemplate->execute($parent, $configurable, $attributes, $templateId);
        $variantIds = $this->syncVariant->execute($templateId, $own, $attributes, $knownIds);
        foreach ($own as $variant) {
            $child = $variant->getProduct();
            $childId = (int)$child->getId();
            $this->exportPrices->execute($childId, (string)$child->getSku(), $variantIds[$childId]);
        }

        return array_keys($separate);
    }

    /**
     * Find the Odoo variants of the children.
     *
     * @param Variant[] $variants
     * @return array Odoo variants by SKU
     */
    private function findBySku(array $variants): array
    {
        $skus = array_map(static fn (Variant $variant) => (string)$variant->getProduct()->getSku(), $variants);
        $rows = $this->odoo->call('product.product', 'search_read', [
            'domain' => [['default_code', 'in', $skus]],
            'fields' => ['default_code', 'product_tmpl_id', 'product_template_attribute_value_ids'],
        ]);

        return array_column($rows, null, 'default_code');
    }

    /**
     * The saved template, or the one a child of this product already is a variant of.
     *
     * @param int $parentId
     * @param Configurable $configurable
     * @param array $found Odoo variants by SKU
     * @return int 0 if there is none yet
     */
    private function getTemplateId(int $parentId, Configurable $configurable, array $found): int
    {
        $saved = (int)$this->queue->getByProductId($parentId)->getOdooTemplateId();
        if ($saved && $this->hasAttributes($saved, $configurable->getAttributeLabels())) {
            return $saved;
        }

        foreach ($configurable->getVariants() as $variant) {
            $child = $variant->getProduct();
            $row = $found[(string)$child->getSku()] ?? null;
            if (empty($row['product_template_attribute_value_ids'])) {
                continue;
            }

            // A child of several configurable products belongs to the first one only.
            if ($this->findParent->execute((int)$child->getId()) === $parentId) {
                return (int)$row['product_tmpl_id'][0];
            }
        }

        return 0;
    }

    /**
     * A saved ID can point at an unrelated product once the Odoo database is replaced.
     *
     * @param int $templateId
     * @param string[] $labels
     * @return bool
     */
    private function hasAttributes(int $templateId, array $labels): bool
    {
        $lines = $this->odoo->call('product.template.attribute.line', 'search_read', [
            'domain' => [['product_tmpl_id', '=', $templateId]],
            'fields' => ['attribute_id'],
        ]);
        $names = array_map(
            static fn (array $line) => str_replace(' (Magento)', '', (string)$line['attribute_id'][1]),
            $lines
        );
        sort($names);
        sort($labels);

        return $names === $labels;
    }

    /**
     * Update a child that is its own product in Odoo.
     *
     * @param Product $child
     * @return void
     */
    private function exportSeparately(Product $child): void
    {
        $odooId = $this->exportProduct->execute($child);
        $this->exportPrices->execute((int)$child->getId(), (string)$child->getSku(), $odooId);
    }
}
