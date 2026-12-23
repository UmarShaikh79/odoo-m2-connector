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

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Service\Message\MessageFormatter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * CLI command that shows the latest export and inbound states.
 *
 * @since 1.0.0
 */
class StatusCommand extends Command
{
    /** @var \MageTips\Odoo\Api\MessageLogRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /** @var \Magento\Framework\Api\SortOrderBuilder */
    private $sortOrderBuilder;

    /** @var \MageTips\Odoo\Api\InboundLogRepositoryInterface */
    private $inbound;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $message;

    /**
     * @param MessageLogRepositoryInterface $repository
     * @param SearchCriteriaBuilder $criteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     * @param InboundLogRepositoryInterface $inbound
     * @param MessageFormatter $message
     */
    public function __construct(
        MessageLogRepositoryInterface $repository,
        SearchCriteriaBuilder $criteriaBuilder,
        SortOrderBuilder $sortOrderBuilder,
        InboundLogRepositoryInterface $inbound,
        MessageFormatter $message
    ) {
        $this->repository = $repository;
        $this->criteriaBuilder = $criteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
        $this->inbound = $inbound;
        $this->message = $message;
        parent::__construct('magetips:odoo:status');
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setDescription((string)__('Show the latest Odoo export states'));
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->showOrders($output);
        $output->writeln('');
        $this->showChanges($output);

        return Command::SUCCESS;
    }

    /**
     * Print the latest order exports.
     *
     * @param OutputInterface $output
     * @return void
     */
    private function showOrders(OutputInterface $output): void
    {
        $orders = $this->getLatestOrders();
        if (empty($orders)) {
            $output->writeln((string)__('No orders in the export log yet.'));
            return;
        }

        $rows = [];
        foreach ($orders as $order) {
            $rows[] = $this->toOrderRow($order);
        }

        $headers = [
            __('Order'),
            __('Status'),
            __('Attempts'),
            __('Odoo ID'),
            __('Next try (UTC)'),
            __('Last error'),
        ];
        $this->showTable($output, $headers, $rows);
    }

    /**
     * Print the latest changes received from Odoo.
     *
     * @param OutputInterface $output
     * @return void
     */
    private function showChanges(OutputInterface $output): void
    {
        $changes = $this->getLatestChanges();
        if (empty($changes)) {
            $output->writeln((string)__('No changes from Odoo yet.'));
            return;
        }

        $rows = [];
        foreach ($changes as $change) {
            $rows[] = $this->toChangeRow($change);
        }

        $output->writeln((string)__('Inbound (Odoo -> Magento), latest 20:'));
        $headers = [
            __('Kind'),
            __('Reference'),
            __('Status'),
            __('Odoo write date'),
            __('Message')
        ];
        $this->showTable($output, $headers, $rows);
    }

    /**
     * Get the newest entries of the export log.
     *
     * @return MessageLogInterface[]
     */
    private function getLatestOrders(): array
    {
        $criteria = $this->latest(MessageLogInterface::ENTITY_ID, 50);

        return $this->repository->getList($criteria)->getItems();
    }

    /**
     * Get the most recently updated entries of the import log.
     *
     * @return InboundLogInterface[]
     */
    private function getLatestChanges(): array
    {
        $criteria = $this->latest(InboundLogInterface::UPDATED_AT, 20);

        return $this->inbound->getList($criteria)->getItems();
    }

    /**
     * Turn one order into a table row.
     *
     * @param MessageLogInterface $order
     * @return array
     */
    private function toOrderRow(MessageLogInterface $order): array
    {
        return [
            $order->getIncrementId(),
            $order->getStatus(),
            $order->getAttempts(),
            $order->getOdooOrderId() ?? '-',
            $order->getNextAttemptAt() ?? '-',
            $this->shorten($order->getLastError()),
        ];
    }

    /**
     * Turn one change from Odoo into a table row.
     *
     * @param InboundLogInterface $change
     * @return array
     */
    private function toChangeRow(InboundLogInterface $change): array
    {
        return [
            $change->getKind(),
            $change->getRef(),
            $change->getStatus(),
            $change->getOdooWriteDate() ?? '-',
            $this->shorten($change->getMessage()),
        ];
    }

    /**
     * Translate a stored message and cut it to fit the table.
     *
     * @param string|null $stored
     * @return string
     */
    private function shorten(?string $stored): string
    {
        return mb_substr($this->message->render($stored), 0, 60);
    }

    /**
     * Print one table.
     *
     * @param OutputInterface $output
     * @param array $headers
     * @param array $rows
     * @return void
     */
    private function showTable(OutputInterface $output, array $headers, array $rows): void
    {
        $table = new Table($output);
        $table->setHeaders($headers);
        $table->setRows($rows);
        $table->render();
    }

    /**
     * Search for the newest records.
     *
     * @param string $field
     * @param int $limit
     * @return SearchCriteria
     */
    private function latest(string $field, int $limit): SearchCriteria
    {
        $sort = $this->sortOrderBuilder->setField($field)->setDirection(SortOrder::SORT_DESC)->create();

        return $this->criteriaBuilder->addSortOrder($sort)->setPageSize($limit)->create();
    }
}
