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

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Queue\Publisher\InboundPublisher;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * CLI command that publishes failed inbound changes again, using the message stored in the row.
 *
 * @since 1.0.0
 */
class InboundRequeueCommand extends Command
{
    /** @var \MageTips\Odoo\Api\InboundLogRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /** @var \Magento\Framework\Api\SortOrderBuilder */
    private $sortOrderBuilder;

    /** @var \MageTips\Odoo\Queue\Publisher\InboundPublisher */
    private $publisher;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param InboundLogRepositoryInterface $repository
     * @param SearchCriteriaBuilder $criteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     * @param InboundPublisher $publisher
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        InboundLogRepositoryInterface $repository,
        SearchCriteriaBuilder $criteriaBuilder,
        SortOrderBuilder $sortOrderBuilder,
        InboundPublisher $publisher,
        Json $json,
        LoggerInterface $logger
    ) {
        $this->repository = $repository;
        $this->criteriaBuilder = $criteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
        $this->publisher = $publisher;
        $this->json = $json;
        $this->logger = $logger;
        parent::__construct('magetips:odoo:inbound:requeue');
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setDescription((string)__('Republish failed Odoo to Magento changes'));
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $republished = 0;
        $failed = 0;
        foreach ($this->getFailed() as $change) {
            if (!$change->getPayload()) {
                continue;
            }

            if ($this->republish($change)) {
                $republished++;
                continue;
            }

            $failed++;
        }

        $output->writeln((string)__('Republished %1 failed change(s).', $republished));
        if ($failed === 0) {
            return Command::SUCCESS;
        }

        $text = __('%1 change(s) could not be republished, see the log.', $failed);
        $output->writeln('<error>' . $text . '</error>');

        return Command::FAILURE;
    }

    /**
     * Publish one stored message again. A problem with it must not stop the others.
     *
     * @param InboundLogInterface $change
     * @return bool True if published
     */
    private function republish(InboundLogInterface $change): bool
    {
        try {
            $topic = $this->getTopic($change);
            $payload = $this->json->unserialize($change->getPayload());
            $this->publisher->publish($topic, $payload);
        } catch (\Throwable $e) {
            $this->logger->error('Republish failed: ' . $e->getMessage(), ['reference' => $change->getRef()]);

            return false;
        }

        return true;
    }

    /**
     * Get the queue a change belongs to.
     *
     * @param InboundLogInterface $change
     * @return string
     */
    private function getTopic(InboundLogInterface $change): string
    {
        if ($change->getKind() === 'stock') {
            return InboundPublisher::TOPIC_STOCK;
        }

        return InboundPublisher::TOPIC_SHIPMENT;
    }

    /**
     * Get the oldest failed changes.
     *
     * @return InboundLogInterface[]
     */
    private function getFailed(): array
    {
        $sort = $this->sortOrderBuilder->setField(InboundLogInterface::ENTITY_ID)
            ->setDirection(SortOrder::SORT_ASC)
            ->create();
        $criteria = $this->criteriaBuilder
            ->addFilter(InboundLogInterface::STATUS, InboundLogInterface::FAILED)
            ->addSortOrder($sort)
            ->setPageSize(100)
            ->create();

        return $this->repository->getList($criteria)->getItems();
    }
}
