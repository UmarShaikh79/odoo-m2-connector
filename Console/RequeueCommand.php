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

use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Service\Export\Order\ReplayOrderService;
use MageTips\Odoo\Service\Export\Order\RequeueOrderService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * CLI command that publishes pending orders and due retries, or replays one dead order.
 *
 * @since 1.0.0
 */
class RequeueCommand extends Command
{
    /** @var \MageTips\Odoo\Api\MessageLogRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Service\Export\Order\ReplayOrderService */
    private $replayer;

    /** @var \MageTips\Odoo\Service\Export\Order\RequeueOrderService */
    private $requeuer;

    /**
     * @param MessageLogRepositoryInterface $repository
     * @param ReplayOrderService $replayer
     * @param RequeueOrderService $requeuer
     */
    public function __construct(
        MessageLogRepositoryInterface $repository,
        ReplayOrderService $replayer,
        RequeueOrderService $requeuer
    ) {
        $this->repository = $repository;
        $this->replayer = $replayer;
        $this->requeuer = $requeuer;
        parent::__construct('magetips:odoo:requeue');
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $description = (string)__('Publish pending orders and due retries to the queue');
        $this->setDescription($description)
            ->addOption(
                'replay',
                null,
                InputOption::VALUE_REQUIRED,
                (string)__('Replay one dead order by order number')
            );
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $incrementId = (string)$input->getOption('replay');
        if ($incrementId) {
            return $this->replayOne($incrementId, $output);
        }

        $output->writeln((string)__('Published %1 message(s).', $this->requeuer->execute()));
        return Command::SUCCESS;
    }

    /**
     * Put one dead order back in the queue.
     *
     * @param string $incrementId
     * @param OutputInterface $output
     * @return int
     */
    private function replayOne(string $incrementId, OutputInterface $output): int
    {
        try {
            $order = $this->repository->getByIncrementId($incrementId);
        } catch (NoSuchEntityException) {
            $order = null;
        }

        if ($order?->getStatus() !== MessageLogInterface::DEAD) {
            $output->writeln('<error>' . __('No dead order with number %1', $incrementId) . '</error>');
            return Command::FAILURE;
        }

        if (!$this->replayer->replay($order)) {
            $output->writeln((string)__('Saved as pending.'));
            return Command::SUCCESS;
        }

        $output->writeln((string)__('Order put back in the queue.'));

        return Command::SUCCESS;
    }
}
