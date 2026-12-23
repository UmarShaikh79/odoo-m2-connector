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

use MageTips\Odoo\Service\Payload\CleanupPayloadService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * magetips:odoo:cleanup - delete old stored payloads now.
 *
 * @since 1.0.0
 */
class CleanupCommand extends Command
{
    /** @var \MageTips\Odoo\Service\Payload\CleanupPayloadService */
    private $cleanup;

    /**
     * @param CleanupPayloadService $cleanup
     */
    public function __construct(CleanupPayloadService $cleanup)
    {
        $this->cleanup = $cleanup;
        parent::__construct('magetips:odoo:cleanup');
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setDescription((string)__('Delete stored payloads older than the configured number of days'));
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln((string)__('Deleted %1 old payload(s).', $this->cleanup->execute()));

        return Command::SUCCESS;
    }
}
