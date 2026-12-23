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

namespace MageTips\Odoo\Service\Export\Price;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageTips\Odoo\Data\Odoo\PriceRule;
use MageTips\Odoo\Mapper\Product\PriceRulesMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;

/**
 * Replaces the pricelist rules of one product in Odoo with the current Magento prices.
 *
 * @since 1.0.0
 */
class ExportPricesService
{
    /** @var OdooClient */
    private $odoo;

    /** @var ProductRepositoryInterface */
    private $productRepository;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var PriceRulesMapper */
    private $rulesMapper;

    /** @var ResolvePricelistService */
    private $resolvePricelist;

    /** @var StorePayloadService */
    private $storePayload;

    /**
     * @param OdooClient $odoo
     * @param ProductRepositoryInterface $productRepository
     * @param StoreManagerInterface $storeManager
     * @param PriceRulesMapper $rulesMapper
     * @param ResolvePricelistService $resolvePricelist
     * @param StorePayloadService $storePayload
     */
    public function __construct(
        OdooClient $odoo,
        ProductRepositoryInterface $productRepository,
        StoreManagerInterface $storeManager,
        PriceRulesMapper $rulesMapper,
        ResolvePricelistService $resolvePricelist,
        StorePayloadService $storePayload
    ) {
        $this->odoo = $odoo;
        $this->productRepository = $productRepository;
        $this->storeManager = $storeManager;
        $this->rulesMapper = $rulesMapper;
        $this->resolvePricelist = $resolvePricelist;
        $this->storePayload = $storePayload;
    }

    /**
     * Write the prices of all websites of the product.
     *
     * @param int $productId Magento product
     * @param string $sku
     * @param int $odooId Odoo product.product
     * @return void
     */
    public function execute(int $productId, string $sku, int $odooId): void
    {
        $rows = $this->getRows($productId, $odooId);
        if ($rows) {
            $this->storePayload->execute('export', 'price', $sku, 'product.pricelist.item', ['vals_list' => $rows]);
        }

        // Only rules of the connector's own price lists are removed, never a merchant's.
        $old = $this->odoo->call('product.pricelist.item', 'search', [
            'domain' => [
                ['product_id', '=', $odooId],
                ['pricelist_id.name', '=like', PriceRulesMapper::PRICELIST_PREFIX . '%'],
            ],
        ]);
        if ($old) {
            $this->odoo->call('product.pricelist.item', 'unlink', ['ids' => $old]);
        }

        if ($rows) {
            $this->odoo->call('product.pricelist.item', 'create', ['vals_list' => $rows]);
        }
    }

    /**
     * Get the rules of all websites as Odoo values.
     *
     * @param int $productId
     * @param int $odooId
     * @return array[]
     */
    private function getRows(int $productId, int $odooId): array
    {
        $rows = [];
        $websiteIds = $this->productRepository->getById($productId)->getWebsiteIds();
        foreach ($websiteIds as $websiteId) {
            $website = $this->storeManager->getWebsite($websiteId);
            $store = $website->getDefaultStore();
            if (!$store) {
                continue;
            }

            $storeId = (int)$store->getId();
            $product = $this->productRepository->getById($productId, false, $storeId, true);
            $currency = (string)$website->getBaseCurrencyCode();
            foreach ($this->rulesMapper->map($product, $website, $storeId, $currency) as $rule) {
                $rows[] = $this->toValues($rule, $odooId);
            }
        }

        return $rows;
    }

    /**
     * Turn a rule into the values of a pricelist item.
     *
     * @param PriceRule $rule
     * @param int $odooId
     * @return array
     */
    private function toValues(PriceRule $rule, int $odooId): array
    {
        $name = (string)$rule->getPricelist();

        return [
            'pricelist_id' => $this->resolvePricelist->getOrCreate($name, (string)$rule->getCurrencyCode()),
            'applied_on' => '0_product_variant',
            'product_id' => $odooId,
            'compute_price' => 'fixed',
            'fixed_price' => $rule->getPrice(),
            'min_quantity' => $rule->getMinQuantity(),
            'date_start' => $rule->getDateStart() ?? false,
            'date_end' => $rule->getDateEnd() ?? false,
        ];
    }
}
