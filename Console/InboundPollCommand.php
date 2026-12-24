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

use MageTips\Odoo\Data\Import\PollResult;
use MageTips\Odoo\Service\Import\Inventory\PollStockService;
use MageTips\Odoo\Service\Import\Shipment\PollShipmentsService;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * CLI command magetips:odoo:inbound:poll.
 *
 * If Odoo is down the command fails and the watermark stays where it was.
 *
 * @since 1.0.0
 */
class InboundPollCommand extends Command
{
    private const KINDS = ['all', 'stock', 'shipment'];

    /** @var \MageTips\Odoo\Service\Import\Inventory\PollStockService */
    private $pollStock;

    /** @var \MageTips\Odoo\Service\Import\Shipment\PollShipmentsService */
    private $pollShipments;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param PollStockService $pollStock
     * @param PollShipmentsService $pollShipments
     * @param LoggerInterface $logger
     * @param Config $config
     */
    public function __construct(
        PollStockService $pollStock,
        PollShipmentsService $pollShipments,
        LoggerInterface $logger,
        Config $config
    ) {
        $this->pollStock = $pollStock;
        $this->pollShipments = $pollShipments;
        $this->logger = $logger;
        $this->config = $config;
        parent::__construct('magetips:odoo:inbound:poll');
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $description = (string)__('Read changes from Odoo (stock, shipments) and publish them to the queue');
        $kindHelp = (string)__('stock, shipment or all');

        $this->setDescription($description);
        $this->addOption('kind', null, InputOption::VALUE_REQUIRED, $kindHelp, 'all');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $kind = (string)$input->getOption('kind');
        if (!in_array($kind, self::KINDS, true)) {
            $text = __('Unknown kind "%1". Use stock, shipment or all.', $kind);
            $output->writeln('<error>' . $text . '</error>');

            return Command::FAILURE;
        }

        try {
            $skipStock = $this->config->isStockExportEnabled();
            if ($skipStock) {
                $text = __('Stock is not read: the stock direction is Magento to Odoo.');
                $output->writeln('<comment>' . $text . '</comment>');
            }

            $stockKinds = $skipStock ? [] : ['all', 'stock'];
            if (in_array($kind, $stockKinds, true)) {
                $this->printResult($output, 'stock', $this->pollStock->execute());
            }

            if (in_array($kind, ['all', 'shipment'], true)) {
                $this->printResult($output, 'shipment', $this->pollShipments->execute());
            }
        } catch (\Throwable $e) {
            $this->logger->error('Manual poll failed: ' . $e->getMessage(), ['exception' => $e]);
            $text = __('Poll failed, watermark not moved: %1', $e->getMessage());
            $output->writeln('<error>' . $text . '</error>');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Print how many changes one poll published.
     *
     * @param OutputInterface $output
     * @param string $kind stock or shipment
     * @param PollResult $result
     * @return void
     */
    private function printResult(OutputInterface $output, string $kind, PollResult $result): void
    {
        $published = $result->getPublished();
        $unchanged = $result->getUnchanged();
        $text = __('%1: %2 published, %3 unchanged', $kind, $published, $unchanged);
        $output->writeln((string)$text);
    }
}
