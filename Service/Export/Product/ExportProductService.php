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
use MageTips\Odoo\Mapper\Product\NetPriceMapper;
use MageTips\Odoo\Mapper\Product\ProductPayloadMapper;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Creates or updates one product in Odoo, found by its SKU.
 *
 * @since 1.0.0
 */
class ExportProductService
{
    /** @var OdooClient */
    private $odoo;

    /** @var ProductPayloadMapper */
    private $payloadMapper;

    /** @var NetPriceMapper */
    private $netPrice;

    /** @var ApplyMappingsService */
    private $applyMappings;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var StorePayloadService */
    private $storePayload;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param OdooClient $odoo
     * @param ProductPayloadMapper $payloadMapper
     * @param NetPriceMapper $netPrice
     * @param ApplyMappingsService $applyMappings
     * @param StoreManagerInterface $storeManager
     * @param StorePayloadService $storePayload
     * @param LoggerInterface $logger
     */
    public function __construct(
        OdooClient $odoo,
        ProductPayloadMapper $payloadMapper,
        NetPriceMapper $netPrice,
        ApplyMappingsService $applyMappings,
        StoreManagerInterface $storeManager,
        StorePayloadService $storePayload,
        LoggerInterface $logger
    ) {
        $this->odoo = $odoo;
        $this->payloadMapper = $payloadMapper;
        $this->netPrice = $netPrice;
        $this->applyMappings = $applyMappings;
        $this->storeManager = $storeManager;
        $this->storePayload = $storePayload;
        $this->logger = $logger;
    }

    /**
     * Write the product.
     *
     * @param Product $product With the values of the default level
     * @return int Odoo product.product ID
     */
    public function execute(Product $product): int
    {
        $found = $this->odoo->call('product.product', 'search_read', [
            'domain' => [['default_code', '=', (string)$product->getSku()]],
            // Filled for a variant: its template has an attribute with more than one value.
            'fields' => ['product_template_variant_value_ids'],
            'limit' => 1,
        ]);
        if (empty($found)) {
            return $this->create($product);
        }

        $id = (int)$found[0]['id'];
        $this->update($product, $id, !empty($found[0]['product_template_variant_value_ids']));

        return $id;
    }

    /**
     * Create the product in Odoo.
     *
     * @param Product $product
     * @return int Odoo product.product ID
     */
    private function create(Product $product): int
    {
        $values = $this->getValues($product, true) + $this->payloadMapper->mapType($product);
        $this->store($product, $values);
        $created = $this->odoo->call('product.product', 'create', ['vals_list' => [$values]]);

        return (int)$created[0];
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
        $price = $this->getListPrice($product);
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

    /**
     * Odoo's sales price is in the company currency, so it is only written when the shop uses the same one.
     *
     * @param Product $product
     * @return float|null
     */
    private function getListPrice(Product $product): ?float
    {
        $store = $this->storeManager->getDefaultStoreView();
        $shopCurrency = (string)$store->getBaseCurrencyCode();
        $companies = $this->odoo->call('res.company', 'search_read', [
            'domain' => [],
            'fields' => ['currency_id'],
            'limit' => 1,
        ]);
        $odooCurrency = (string)($companies[0]['currency_id'][1] ?? '');
        if ($odooCurrency !== $shopCurrency) {
            $this->logger->warning(
                'sales price not written: Odoo and the shop use different currencies, see the pricelists',
                ['sku' => $product->getSku(), 'odoo' => $odooCurrency, 'shop' => $shopCurrency]
            );

            return null;
        }

        return $this->netPrice->map($product, (float)$product->getPrice(), (int)$store->getId());
    }
}
