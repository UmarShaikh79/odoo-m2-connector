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

use MageTips\Odoo\Data\Field\FieldOption;
use MageTips\Odoo\Service\Mapping\GetMagentoFieldsService;
use MageTips\Odoo\Service\Mapping\GetOdooFieldsService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * CLI command that lists the fields available for mapping.
 *
 * @since 1.0.0
 */
class MappingFieldsCommand extends Command
{
    /** @var \MageTips\Odoo\Service\Mapping\GetMagentoFieldsService */
    private $magentoFields;

    /** @var \MageTips\Odoo\Service\Mapping\GetOdooFieldsService */
    private $odooFields;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param GetMagentoFieldsService $magentoFields
     * @param GetOdooFieldsService $odooFields
     * @param LoggerInterface $logger
     */
    public function __construct(
        GetMagentoFieldsService $magentoFields,
        GetOdooFieldsService $odooFields,
        LoggerInterface $logger
    ) {
        $this->magentoFields = $magentoFields;
        $this->odooFields = $odooFields;
        $this->logger = $logger;
        parent::__construct('magetips:odoo:mapping:fields');
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $description = (string)__('List the Magento and Odoo fields available for mapping');
        $entityHelp = (string)__('order or customer');

        $this->setDescription($description);
        $this->addArgument('entity', InputArgument::REQUIRED, $entityHelp);
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $entity = (string)$input->getArgument('entity');
        try {
            $magento = $this->magentoFields->execute($entity);
            $odoo = $this->odooFields->execute($entity);
        } catch (\Throwable $e) {
            $this->logger->error('Field list failed: ' . $e->getMessage(), ['exception' => $e]);
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $this->showFields($output, 'Magento', $magento);
        $this->showFields($output, 'Odoo', $odoo);

        return Command::SUCCESS;
    }

    /**
     * Print one list.
     *
     * @param OutputInterface $output
     * @param string $system
     * @param FieldOption[] $fields
     * @return void
     */
    private function showFields(OutputInterface $output, string $system, array $fields): void
    {
        $rows = [];
        foreach ($fields as $field) {
            $rows[] = [$field->getCode(), $field->getLabel(), $field->getType(), $field->getSourceType() ?? '-'];
        }

        $output->writeln((string)__('%1 fields: %2', $system, count($rows)));
        $table = new Table($output);
        $table->setHeaders([__('Field'), __('Label'), __('Type'), __('Source')]);
        $table->setRows($rows);
        $table->render();
    }
}
