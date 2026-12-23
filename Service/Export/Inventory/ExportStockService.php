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

namespace MageTips\Odoo\Service\Export\Inventory;

use MageTips\Odoo\Api\StockSyncRepositoryInterface;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Sends the quantities that changed since they were last sent.
 *
 * Comparing with what was sent also catches imports, shipments and API changes, which fire no product event.
 *
 * @since 1.0.0
 */
class ExportStockService
{
    /** @var StockSyncRepositoryInterface */
    private $repository;

    /** @var ResolveLocationService */
    private $resolveLocation;

    /** @var SendStockService */
    private $sendStock;

    /** @var Config */
    private $config;

    /** @var MessageFormatter */
    private $formatter;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param StockSyncRepositoryInterface $repository
     * @param ResolveLocationService $resolveLocation
     * @param SendStockService $sendStock
     * @param Config $config
     * @param MessageFormatter $formatter
     * @param LoggerInterface $logger
     */
    public function __construct(
        StockSyncRepositoryInterface $repository,
        ResolveLocationService $resolveLocation,
        SendStockService $sendStock,
        Config $config,
        MessageFormatter $formatter,
        LoggerInterface $logger
    ) {
        $this->repository = $repository;
        $this->resolveLocation = $resolveLocation;
        $this->sendStock = $sendStock;
        $this->config = $config;
        $this->formatter = $formatter;
        $this->logger = $logger;
    }

    /**
     * Send one batch.
     *
     * @param int $limit
     * @return int Number of SKUs handled; 0 when nothing is left to do
     * @throws TransientException Odoo cannot be reached; the rest is sent on the next run
     * @throws PermanentException The location is wrong
     */
    public function execute(int $limit = 200): int
    {
        $location = $this->config->getOdooLocation();
        $changed = $this->repository->getChanged($this->config->getSourceCode(), $location, $limit);
        if (!$changed) {
            return 0;
        }

        $locationId = $this->resolveLocation->execute();
        foreach ($changed as $sku => $quantity) {
            $this->send((string)$sku, $quantity, $location, $locationId);
        }

        return count($changed);
    }

    /**
     * Send one SKU and remember the result. A bad SKU does not stop the others.
     *
     * @param string $sku
     * @param float $quantity
     * @param string $location
     * @param int $locationId
     * @return void
     */
    private function send(string $sku, float $quantity, string $location, int $locationId): void
    {
        try {
            $this->sendStock->execute($sku, $quantity, $locationId);
        } catch (PermanentException $e) {
            $this->logger->warning('stock not written: ' . $this->formatter->english($e), ['sku' => $sku]);
            $this->repository->save($sku, $quantity, $location, $this->formatter->encode($e));
            return;
        }

        $this->repository->save($sku, $quantity, $location);
    }
}
