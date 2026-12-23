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

namespace MageTips\Odoo\Cron;

use MageTips\Odoo\Service\Import\Inventory\PollStockService;
use MageTips\Odoo\Service\Import\Shipment\PollShipmentsService;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Cron job that reads stock and shipment changes from Odoo.
 *
 * @since 1.0.0
 */
class PollInbound
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Import\Inventory\PollStockService */
    private $pollStock;

    /** @var \MageTips\Odoo\Service\Import\Shipment\PollShipmentsService */
    private $pollShipments;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Config $config
     * @param PollStockService $pollStock
     * @param PollShipmentsService $pollShipments
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        PollStockService $pollStock,
        PollShipmentsService $pollShipments,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->pollStock = $pollStock;
        $this->pollShipments = $pollShipments;
        $this->logger = $logger;
    }

    /**
     * Poll Odoo if the import is enabled.
     *
     * Each poll handles its own problems, so one of them failing does not stop the other.
     *
     * @return void
     */
    public function execute(): void
    {
        if ($this->config->isStockImportEnabled()) {
            $this->pollStockChanges();
        }

        if ($this->config->isShipmentImportEnabled()) {
            $this->pollShipmentChanges();
        }
    }

    /**
     * Read the stock changes.
     *
     * @return void
     */
    private function pollStockChanges(): void
    {
        try {
            $this->pollStock->execute();
        } catch (\Throwable $e) {
            $this->logger->error('poll of stock failed: ' . $e->getMessage(), ['exception' => $e]);
        }
    }

    /**
     * Read the new deliveries.
     *
     * @return void
     */
    private function pollShipmentChanges(): void
    {
        try {
            $this->pollShipments->execute();
        } catch (\Throwable $e) {
            $this->logger->error('poll of shipment failed: ' . $e->getMessage(), ['exception' => $e]);
        }
    }
}
