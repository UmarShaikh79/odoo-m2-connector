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

use MageTips\Odoo\Service\Export\Product\QueueAllProductsService;
use MageTips\Odoo\System\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento magetips:odoo:product:export
 *
 * @since 1.0.0
 */
class ProductExportCommand extends Command
{
    private const SKU = 'sku';
    private const ALL = 'all';

    /** @var \MageTips\Odoo\Service\Export\Product\QueueAllProductsService */
    private $queueAll;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param QueueAllProductsService $queueAll
     * @param Config $config
     */
    public function __construct(
        QueueAllProductsService $queueAll,
        Config $config
    ) {
        $this->queueAll = $queueAll;
        $this->config = $config;
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('magetips:odoo:product:export');
        $this->setDescription('Queue simple and virtual products for export to Odoo');
        $this->addOption(self::SKU, null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'SKU');
        $this->addOption(self::ALL, null, InputOption::VALUE_NONE, 'All products');
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->config->isEnabled() || !$this->config->isProductExportEnabled()) {
            $output->writeln('<error>Turn on the connector and "Send products to Odoo" first.</error>');

            return Command::FAILURE;
        }

        $skus = (array)$input->getOption(self::SKU);
        if (!$skus && !$input->getOption(self::ALL)) {
            $output->writeln('<error>Give --sku=... or --all.</error>');

            return Command::FAILURE;
        }

        $count = $this->queueAll->execute($skus);
        $output->writeln(sprintf('<info>%d product(s) queued.</info>', $count));

        return Command::SUCCESS;
    }
}
