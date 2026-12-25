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

namespace MageTips\Odoo\Service\Export\Product;

use Magento\Catalog\Model\Product;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Mapper\Product\ProductPayloadMapper;
use MageTips\Odoo\Service\Export\Price\GetListPriceService;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Creates or updates one product in Odoo, found by its SKU.
 *
 * @since 1.0.0
 */
class ExportProductService
{
    /** @var GetCategoryValuesService */
    private $getCategoryValues;

    /** @var LockService */
    private $lock;

    /** @var OdooClient */
    private $odoo;

    /** @var GetListPriceService */
    private $getListPrice;

    /** @var ProductPayloadMapper */
    private $payloadMapper;

    /** @var ApplyMappingsService */
    private $applyMappings;

    /** @var StorePayloadService */
    private $storePayload;

    /**
     * @param LockService $lock
     * @param OdooClient $odoo
     * @param GetCategoryValuesService $getCategoryValues
     * @param ProductPayloadMapper $payloadMapper
     * @param GetListPriceService $getListPrice
     * @param ApplyMappingsService $applyMappings
     * @param StorePayloadService $storePayload
     */
    public function __construct(
        LockService $lock,
        OdooClient $odoo,
        GetCategoryValuesService $getCategoryValues,
        ProductPayloadMapper $payloadMapper,
        GetListPriceService $getListPrice,
        ApplyMappingsService $applyMappings,
        StorePayloadService $storePayload
    ) {
        $this->lock = $lock;
        $this->odoo = $odoo;
        $this->getCategoryValues = $getCategoryValues;
        $this->payloadMapper = $payloadMapper;
        $this->getListPrice = $getListPrice;
        $this->applyMappings = $applyMappings;
        $this->storePayload = $storePayload;
    }

    /**
     * Write the product.
     *
     * @param Product $product With the values of the default level
     * @return int Odoo product.product ID
     */
    public function execute(Product $product): int
    {
        $found = $this->find($product);
        if (empty($found)) {
            return $this->create($product);
        }

        $id = (int)$found[0]['id'];
        $this->update($product, $id, !empty($found[0]['product_template_attribute_value_ids']));

        return $id;
    }

    /**
     * Find the product in Odoo by its SKU.
     *
     * @param Product $product
     * @return array
     */
    private function find(Product $product): array
    {
        return $this->odoo->call('product.product', 'search_read', [
            'domain' => [['default_code', '=', (string)$product->getSku()]],
            // Filled for a variant, also while its template has one variant only.
            'fields' => ['product_template_attribute_value_ids'],
            'limit' => 1,
        ]);
    }

    /**
     * Create the product in Odoo.
     *
     * @param Product $product
     * @return int Odoo product.product ID
     */
    private function create(Product $product): int
    {
        $values = $this->getValues($product, true)
            + $this->payloadMapper->mapType($product)
            + $this->getCategoryValues->execute($product);
        $this->store($product, $values);

        // The same product can be saved again while it is exported, so look once more before creating.
        return $this->lock->execute('product_' . (int)$product->getId(), function () use ($product, $values) {
            $found = $this->find($product);
            if ($found) {
                return (int)$found[0]['id'];
            }

            $created = $this->odoo->call('product.product', 'create', ['vals_list' => [$values]]);

            return (int)$created[0];
        });
    }

    /**
     * Update the product. A variant gets its own fields only, so the other variants keep their name and price.
     *
     * @param Product $product
     * @param int $id
     * @param bool $isVariant
     * @return void
     */
    private function update(Product $product, int $id, bool $isVariant): void
    {
        $values = $this->getValues($product, false);
        if ($isVariant) {
            $values = $this->payloadMapper->mapVariant($values);
        }

        $this->store($product, $values);
        $this->odoo->call('product.product', 'write', ['ids' => [$id], 'vals' => $values]);
    }

    /**
     * Get the values to write.
     *
     * @param Product $product
     * @param bool $isNew
     * @return array
     */
    private function getValues(Product $product, bool $isNew): array
    {
        $price = $this->getListPrice->execute($product);
        $mapped = $this->applyMappings->executeForProduct($product, $isNew);

        // The connector's own fields win over mapped ones.
        return $this->payloadMapper->map($product, $price) + $mapped;
    }

    /**
     * Keep the payload for the admin.
     *
     * @param Product $product
     * @param array $values
     * @return void
     */
    private function store(Product $product, array $values): void
    {
        $sku = (string)$product->getSku();
        $this->storePayload->execute('export', 'product', $sku, 'product.product', $values);
    }
}
