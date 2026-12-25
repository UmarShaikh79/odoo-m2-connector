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

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\Phrase;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Service\Export\Price\ExportPricesService;
use MageTips\Odoo\Service\Export\Product\Configurable\ExportConfigurableService;
use MageTips\Odoo\Service\Export\Product\Configurable\FindParentService;
use MageTips\Odoo\Service\Export\Queue\QueueProductService;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Sends a product to Odoo on its own, as a configurable product, or with its parent.
 *
 * @since 1.0.0
 */
class RouteProductExportService
{
    /** @var Config */
    private $config;

    /** @var ExportProductService */
    private $exportProduct;

    /** @var ExportPricesService */
    private $exportPrices;

    /** @var LockService */
    private $lock;

    /** @var ExportConfigurableService */
    private $exportConfigurable;

    /** @var FindParentService */
    private $findParent;

    /** @var ProductRepositoryInterface */
    private $productRepository;

    /** @var QueueProductService */
    private $queueProduct;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param Config $config
     * @param ExportProductService $exportProduct
     * @param ExportPricesService $exportPrices
     * @param LockService $lock
     * @param ExportConfigurableService $exportConfigurable
     * @param FindParentService $findParent
     * @param ProductRepositoryInterface $productRepository
     * @param QueueProductService $queueProduct
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        ExportProductService $exportProduct,
        ExportPricesService $exportPrices,
        LockService $lock,
        ExportConfigurableService $exportConfigurable,
        FindParentService $findParent,
        ProductRepositoryInterface $productRepository,
        QueueProductService $queueProduct,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->exportProduct = $exportProduct;
        $this->exportPrices = $exportPrices;
        $this->lock = $lock;
        $this->exportConfigurable = $exportConfigurable;
        $this->findParent = $findParent;
        $this->productRepository = $productRepository;
        $this->queueProduct = $queueProduct;
        $this->logger = $logger;
    }

    /**
     * Export the product.
     *
     * @param Product $product With the values of the default level
     * @return Phrase|null A note to keep with the result
     */
    public function execute(Product $product): ?Phrase
    {
        if ($product->getTypeId() === Configurable::TYPE_CODE) {
            return $this->exportWithVariants($product);
        }

        $parentId = $this->config->isConfigurableExportEnabled()
            ? $this->findParent->execute((int)$product->getId())
            : 0;
        if ($parentId) {
            $parent = $this->productRepository->getById($parentId);
            $this->queueProduct->execute($parentId, (string)$parent->getSku());

            return null;
        }

        $odooId = $this->exportProduct->execute($product);
        $this->exportPrices->execute((int)$product->getId(), (string)$product->getSku(), $odooId);
        $this->logger->info('product exported', ['sku' => $product->getSku(), 'odoo_id' => $odooId]);

        return null;
    }

    /**
     * Export a configurable product.
     *
     * @param Product $product
     * @return Phrase|null
     */
    private function exportWithVariants(Product $product): ?Phrase
    {
        // One at a time: configurable products share attributes, and a second save must not create a second product.
        $separate = $this->lock->execute(
            LockService::SHARED,
            fn () => $this->exportConfigurable->execute($product)
        );
        $this->logger->info('configurable product exported', ['sku' => $product->getSku()]);
        if (!$separate) {
            return null;
        }

        $skus = implode(', ', $separate);
        $context = ['sku' => $product->getSku(), 'skus' => $skus];
        $this->logger->warning('children stayed separate Odoo products', $context);

        return __('Already separate products in Odoo, not made variants: %1', $skus);
    }
}
