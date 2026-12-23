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

namespace MageTips\Odoo\Service\Import\Inventory;

use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Writes Odoo's quantity again after a shipment.
 *
 * Creating a shipment lowers the Magento quantity, but Odoo has already counted that delivery, so without
 * this the units could be subtracted twice.
 *
 * @since 1.0.0
 */
class RefreshStockService
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Import\Inventory\SaveSourceItemService */
    private $saveSourceItem;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Config $config
     * @param OdooClient $odoo
     * @param SaveSourceItemService $saveSourceItem
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        OdooClient $odoo,
        SaveSourceItemService $saveSourceItem,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->odoo = $odoo;
        $this->saveSourceItem = $saveSourceItem;
        $this->logger = $logger;
    }

    /**
     * Refresh the given products. Never throws: the shipment already exists.
     *
     * @param string[] $skus
     * @return void
     */
    public function execute(array $skus): void
    {
        if (!$this->config->isStockImportEnabled()) {
            return;
        }

        try {
            $this->refresh($skus);
        } catch (\Throwable $e) {
            $this->logger->error(
                'could not refresh stock after shipment: ' . $e->getMessage(),
                ['skus' => $skus]
            );
        }
    }

    /**
     * Read the quantities from Odoo and save them.
     *
     * @param string[] $skus
     * @return void
     */
    private function refresh(array $skus): void
    {
        $products = $this->odoo->call('product.product', 'search_read', [
            'domain' => [['default_code', 'in', array_values($skus)]],
            'fields' => ['default_code', 'qty_available'],
        ]);
        foreach ($products as $product) {
            $this->saveSourceItem->execute((string)$product['default_code'], (float)$product['qty_available']);
        }
    }
}
