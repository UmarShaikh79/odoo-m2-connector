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

namespace MageTips\Odoo\Console;

use MageTips\Odoo\Api\StockSyncRepositoryInterface;
use MageTips\Odoo\Service\Export\Inventory\ExportStockService;
use MageTips\Odoo\System\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento magetips:odoo:stock:export
 *
 * @since 1.0.0
 */
class StockExportCommand extends Command
{
    private const ALL = 'all';

    /** @var \MageTips\Odoo\Service\Export\Inventory\ExportStockService */
    private $exportStock;

    /** @var \MageTips\Odoo\Api\StockSyncRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param ExportStockService $exportStock
     * @param StockSyncRepositoryInterface $repository
     * @param Config $config
     */
    public function __construct(
        ExportStockService $exportStock,
        StockSyncRepositoryInterface $repository,
        Config $config
    ) {
        $this->exportStock = $exportStock;
        $this->repository = $repository;
        $this->config = $config;
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('magetips:odoo:stock:export');
        $this->setDescription('Send changed stock quantities to Odoo');
        $this->addOption(self::ALL, null, InputOption::VALUE_NONE, 'Send all quantities again');
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->isTurnedOn()) {
            $output->writeln('<error>Turn on the connector and set the stock direction to Magento to Odoo.</error>');

            return Command::FAILURE;
        }

        if ($input->getOption(self::ALL)) {
            $this->repository->clear();
        }

        $total = 0;
        try {
            do {
                $count = $this->exportStock->execute();
                $total += $count;
            } while ($count);
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>%d SKU(s) handled. Failures are in the log.</info>', $total));

        return Command::SUCCESS;
    }

    /**
     * Are the connector and the stock export both on?
     *
     * @return bool
     */
    private function isTurnedOn(): bool
    {
        if (!$this->config->isEnabled()) {
            return false;
        }

        return $this->config->isStockExportEnabled();
    }
}
