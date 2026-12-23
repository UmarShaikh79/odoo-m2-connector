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

use MageTips\Odoo\Service\Export\Inventory\ExportStockService;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Cron entry of the stock export.
 *
 * @since 1.0.0
 */
class ExportStock
{
    /** @var Config */
    private $config;

    /** @var ExportStockService */
    private $exportStock;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param Config $config
     * @param ExportStockService $exportStock
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        ExportStockService $exportStock,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->exportStock = $exportStock;
        $this->logger = $logger;
    }

    /**
     * Run it.
     *
     * @return void
     */
    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        if (!$this->config->isStockExportEnabled()) {
            return;
        }

        try {
            $this->exportStock->execute();
        } catch (\Throwable $e) {
            $this->logger->error('stock export failed: ' . $e->getMessage(), ['exception' => $e]);
        }
    }
}
