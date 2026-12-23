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

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Data\Import\StockChange;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Sets the Magento source quantity to Odoo's on-hand quantity.
 *
 * The value is absolute, so a repeated message is harmless. Outcomes are written to the inbound log.
 *
 * @since 1.0.0
 */
class UpdateStockService
{
    /** @var \MageTips\Odoo\Service\Import\InboundResultService */
    private $results;

    /** @var \MageTips\Odoo\Service\Payload\StorePayloadService */
    private $storePayload;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Magento\Catalog\Api\ProductRepositoryInterface */
    private $products;

    /** @var \MageTips\Odoo\Service\Import\Inventory\SaveSourceItemService */
    private $saveSourceItem;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param InboundResultService $results
     * @param StorePayloadService $storePayload
     * @param Json $json
     * @param ProductRepositoryInterface $products
     * @param SaveSourceItemService $saveSourceItem
     * @param MessageFormatter $formatter
     * @param LoggerInterface $logger
     * @param Config $config
     */
    public function __construct(
        InboundResultService $results,
        StorePayloadService $storePayload,
        Json $json,
        ProductRepositoryInterface $products,
        SaveSourceItemService $saveSourceItem,
        MessageFormatter $formatter,
        LoggerInterface $logger,
        Config $config
    ) {
        $this->results = $results;
        $this->storePayload = $storePayload;
        $this->json = $json;
        $this->products = $products;
        $this->saveSourceItem = $saveSourceItem;
        $this->formatter = $formatter;
        $this->logger = $logger;
        $this->config = $config;
    }

    /**
     * Apply one stock change.
     *
     * @param StockChange $change
     * @param string $message Original queue message, kept if it fails
     * @return void
     */
    public function execute(StockChange $change, string $message): void
    {
        $sku = $change->getSku();
        $writeDate = $change->getWriteDate();
        // A message left from before the direction was changed must not overwrite the master.
        if ($this->config->isStockExportEnabled()) {
            $this->logger->info('Stock skipped, Magento is the master', ['sku' => $sku]);
            return;
        }

        // Older or duplicate message.
        if ($this->results->isHandled('stock', $sku, $writeDate)) {
            return;
        }

        $this->storePayload->execute('import', 'stock', $sku, 'stock', (array)$this->json->unserialize($message));

        try {
            $this->products->get($sku);
            $this->saveSourceItem->execute($sku, $change->getQuantity());
            $result = $this->formatter->encode(__('Quantity set to %1', $change->getQuantity()));
            $this->results->record('stock', $sku, InboundLogInterface::APPLIED, $writeDate, $result);
        } catch (NoSuchEntityException) {
            $reason = $this->formatter->encode(__('SKU does not exist in Magento (Odoo-only product)'));
            $this->results->record('stock', $sku, InboundLogInterface::SKIPPED, $writeDate, $reason);
            $this->logger->info('Stock skipped, unknown SKU', ['sku' => $sku]);
        } catch (\Throwable $e) {
            $error = $this->formatter->encode($e);
            $this->results->record('stock', $sku, InboundLogInterface::FAILED, $writeDate, $error, $message);
            $this->logger->error('stock apply failed', ['sku' => $sku, 'exception' => $e]);
        }
    }
}
