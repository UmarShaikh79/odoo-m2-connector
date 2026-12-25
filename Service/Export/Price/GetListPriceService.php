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

use Magento\Catalog\Model\Product;
use Magento\Store\Model\StoreManagerInterface;
use MageTips\Odoo\Mapper\Product\NetPriceMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;
use Psr\Log\LoggerInterface;

/**
 * Gets the sales price for Odoo.
 *
 * @since 1.0.0
 */
class GetListPriceService
{
    /** @var OdooClient */
    private $odoo;

    /** @var NetPriceMapper */
    private $netPrice;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param OdooClient $odoo
     * @param NetPriceMapper $netPrice
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        OdooClient $odoo,
        NetPriceMapper $netPrice,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->odoo = $odoo;
        $this->netPrice = $netPrice;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * Odoo's sales price is in the company currency, so it is only written when the shop uses the same one.
     *
     * @param Product $product
     * @return float|null
     */
    public function execute(Product $product): ?float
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
