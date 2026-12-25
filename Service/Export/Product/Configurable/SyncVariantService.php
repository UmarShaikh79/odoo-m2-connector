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
use MageTips\Odoo\Data\Product\OdooAttribute;
use MageTips\Odoo\Data\Product\Variant;
use MageTips\Odoo\Mapper\Product\ProductPayloadMapper;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Creates or updates the variants of a product template.
 *
 * @since 1.0.0
 */
class SyncVariantService
{
    /** @var OdooClient */
    private $odoo;

    /** @var ProductPayloadMapper */
    private $payloadMapper;

    /** @var ApplyMappingsService */
    private $applyMappings;

    /** @var StorePayloadService */
    private $storePayload;

    /**
     * @param OdooClient $odoo
     * @param ProductPayloadMapper $payloadMapper
     * @param ApplyMappingsService $applyMappings
     * @param StorePayloadService $storePayload
     */
    public function __construct(
        OdooClient $odoo,
        ProductPayloadMapper $payloadMapper,
        ApplyMappingsService $applyMappings,
        StorePayloadService $storePayload
    ) {
        $this->odoo = $odoo;
        $this->payloadMapper = $payloadMapper;
        $this->applyMappings = $applyMappings;
        $this->storePayload = $storePayload;
    }

    /**
     * Write one variant per child. A child is found by its SKU, else by its options.
     *
     * @param int $templateId
     * @param Variant[] $variants
     * @param OdooAttribute[] $attributes
     * @param int[] $knownIds product.product IDs of this template, by SKU
     * @return int[] product.product IDs by Magento product ID
     */
    public function execute(int $templateId, array $variants, array $attributes, array $knownIds): array
    {
        $templateValueIds = $this->getTemplateValueIds($templateId);
        $combinations = $this->getCombinations($templateId);
        $variantIds = [];
        foreach ($variants as $variant) {
            $child = $variant->getProduct();
            $valueIds = $this->getValueIds($variant, $attributes, $templateValueIds);
            $id = $knownIds[$child->getSku()] ?? $combinations[$this->getKey($valueIds)] ?? 0;
            $variantIds[(int)$child->getId()] = $id
                ? $this->update($child, $id)
                : $this->create($child, $templateId, $valueIds);
        }

        return $variantIds;
    }

    /**
     * Get the value IDs as the template knows them.
     *
     * @param int $templateId
     * @return int[] product.template.attribute.value IDs by product.attribute.value ID
     */
    private function getTemplateValueIds(int $templateId): array
    {
        $rows = $this->odoo->call('product.template.attribute.value', 'search_read', [
            'domain' => [['product_tmpl_id', '=', $templateId]],
            'fields' => ['product_attribute_value_id'],
        ]);
        $ids = [];
        foreach ($rows as $row) {
            $ids[(int)$row['product_attribute_value_id'][0]] = (int)$row['id'];
        }

        return $ids;
    }

    /**
     * Get the variants the template has.
     *
     * @param int $templateId
     * @return int[] product.product IDs by combination, archived ones included
     */
    private function getCombinations(int $templateId): array
    {
        $rows = $this->odoo->call('product.product', 'search_read', [
            'domain' => [['product_tmpl_id', '=', $templateId], ['active', 'in', [true, false]]],
            'fields' => ['product_template_attribute_value_ids'],
        ]);
        $ids = [];
        foreach ($rows as $row) {
            $ids[$this->getKey($row['product_template_attribute_value_ids'])] = (int)$row['id'];
        }

        return $ids;
    }

    /**
     * Get the template value IDs of one child.
     *
     * @param Variant $variant
     * @param OdooAttribute[] $attributes
     * @param int[] $templateValueIds
     * @return int[]
     */
    private function getValueIds(Variant $variant, array $attributes, array $templateValueIds): array
    {
        $ids = [];
        foreach ($variant->getOptions() as $label => $option) {
            $ids[] = $templateValueIds[$attributes[$label]->getValueIds()[$option]];
        }

        return $ids;
    }

    /**
     * Make one key of a combination.
     *
     * @param int[] $valueIds
     * @return string
     */
    private function getKey(array $valueIds): string
    {
        sort($valueIds);

        return implode(',', $valueIds);
    }

    /**
     * Update a variant.
     *
     * @param Product $child
     * @param int $id
     * @return int
     */
    private function update(Product $child, int $id): int
    {
        $values = $this->getValues($child, false);
        $this->store($child, $values);
        $this->odoo->call('product.product', 'write', ['ids' => [$id], 'vals' => $values]);

        return $id;
    }

    /**
     * Create the product.
     *
     * @param Product $child
     * @param int $templateId
     * @param int[] $valueIds
     * @return int
     */
    private function create(Product $child, int $templateId, array $valueIds): int
    {
        $values = $this->getValues($child, true) + [
            'product_tmpl_id' => $templateId,
            'product_template_attribute_value_ids' => [[6, 0, $valueIds]],
        ];
        $this->store($child, $values);
        $created = $this->odoo->call('product.product', 'create', ['vals_list' => [$values]]);

        return (int)$created[0];
    }

    /**
     * Get the values to write.
     *
     * @param Product $child
     * @param bool $isNew
     * @return array
     */
    private function getValues(Product $child, bool $isNew): array
    {
        $mapped = $this->applyMappings->executeForProduct($child, $isNew);

        return $this->payloadMapper->mapVariant($this->payloadMapper->map($child, null) + $mapped);
    }

    /**
     * Keep the payload for the admin.
     *
     * @param Product $child
     * @param array $values
     * @return void
     */
    private function store(Product $child, array $values): void
    {
        $sku = (string)$child->getSku();
        $this->storePayload->execute('export', 'product', $sku, 'product.product', $values);
    }
}
