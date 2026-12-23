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

use Magento\Framework\FlagManager;
use MageTips\Odoo\Data\Import\PollResult;
use MageTips\Odoo\Data\Import\StockChange;
use MageTips\Odoo\Mapper\Import\PollResultMapper;
use MageTips\Odoo\Mapper\Inventory\StockProductMapper;
use MageTips\Odoo\Queue\Publisher\InboundPublisher;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Odoo\ReadAllRecordsService;

/**
 * Queues the stock changes of Odoo.
 *
 * The watermark only moves after every message was published, so a crash or an outage means "poll again".
 *
 * @since 1.0.0
 */
class PollStockService
{
    private const EPOCH = '1970-01-01 00:00:00';

    /** Saved position: the newest Odoo write_date already read. */
    private const CURSOR_FLAG = 'magetips_odoo_cursor_stock';

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Odoo\ReadAllRecordsService */
    private $readAll;

    /** @var \MageTips\Odoo\Service\Import\InboundResultService */
    private $results;

    /** @var \Magento\Framework\FlagManager */
    private $flagManager;

    /** @var \MageTips\Odoo\Queue\Publisher\InboundPublisher */
    private $publisher;

    /** @var \MageTips\Odoo\Mapper\Import\PollResultMapper */
    private $resultMapper;

    /** @var \MageTips\Odoo\Mapper\Inventory\StockProductMapper */
    private $productMapper;

    /**
     * @param OdooClient $odoo
     * @param ReadAllRecordsService $readAll
     * @param InboundResultService $results
     * @param FlagManager $flagManager
     * @param InboundPublisher $publisher
     * @param StockProductMapper $productMapper
     * @param PollResultMapper $resultMapper
     */
    public function __construct(
        OdooClient $odoo,
        ReadAllRecordsService $readAll,
        InboundResultService $results,
        FlagManager $flagManager,
        InboundPublisher $publisher,
        StockProductMapper $productMapper,
        PollResultMapper $resultMapper
    ) {
        $this->odoo = $odoo;
        $this->readAll = $readAll;
        $this->results = $results;
        $this->flagManager = $flagManager;
        $this->publisher = $publisher;
        $this->productMapper = $productMapper;
        $this->resultMapper = $resultMapper;
    }

    /**
     * Queue every stock change since the last run.
     *
     * @param int $pageSize
     * @return PollResult
     */
    public function execute(int $pageSize = 500): PollResult
    {
        $cursor = $this->flagManager->getFlagData(self::CURSOR_FLAG) ?? self::EPOCH;
        $quants = $this->readAll->execute('stock.quant', [
            'domain' => [['write_date', '>=', $cursor], ['location_id.usage', '=', 'internal']],
            'fields' => ['product_id', 'write_date'],
        ], $pageSize);
        if (empty($quants)) {
            return $this->resultMapper->map(0, 0);
        }

        $changed = $this->latestChangePerProduct($quants);
        $watermark = max($cursor, max($changed));
        $products = $this->odoo->call('product.product', 'search_read', [
            'domain' => [['id', 'in', array_keys($changed)]],
            'fields' => ['default_code', 'qty_available'],
        ]);
        $published = 0;
        $unchanged = 0;
        foreach ($products as $product) {
            $writeDate = $changed[(int)$product['id']] ?? $watermark;
            $change = $this->productMapper->map($product, $writeDate);
            if ($this->publish($change)) {
                $published++;
                continue;
            }

            $unchanged++;
        }

        $this->flagManager->saveFlag(self::CURSOR_FLAG, $watermark);

        return $this->resultMapper->map($published, $unchanged);
    }

    /**
     * Get the latest change time of each product.
     *
     * @param array $quants
     * @return array<int, string> Product ID => write date
     */
    private function latestChangePerProduct(array $quants): array
    {
        $changed = [];
        foreach ($quants as $quant) {
            $productId = (int)$quant['product_id'][0];
            $changed[$productId] = max($changed[$productId] ?? '', (string)$quant['write_date']);
        }

        return $changed;
    }

    /**
     * Queue one stock change, unless it has no SKU or was already handled.
     *
     * @param StockChange $change
     * @return bool True if queued
     */
    private function publish(StockChange $change): bool
    {
        $sku = $change->getSku();
        if (empty($sku)) {
            return false;
        }

        if ($this->results->isHandled('stock', $sku, $change->getWriteDate())) {
            return false;
        }

        $this->publisher->publish($this->publisher::TOPIC_STOCK, $change->__toArray());

        return true;
    }
}
