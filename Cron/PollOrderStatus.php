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

use MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService;
use MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService;
use Psr\Log\LoggerInterface;

/**
 * Cron job that follows order changes made in Odoo.
 *
 * @since 1.0.0
 */
class PollOrderStatus
{
    /** @var \MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService */
    private $syncStatus;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService */
    private $publishQueued;

    /**
     * @param \MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService $syncStatus
     * @param \Psr\Log\LoggerInterface $logger
     * @param \MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService $publishQueued
     */
    public function __construct(
        SyncOrderStatusService $syncStatus,
        LoggerInterface $logger,
        PublishQueuedChangesService $publishQueued
    ) {
        $this->syncStatus = $syncStatus;
        $this->logger = $logger;
        $this->publishQueued = $publishQueued;
    }

    /**
     * Check for changes, then queue the ones to be written.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->poll();
        // Also when Odoo cannot be reached: earlier changes may still wait.
        $this->publishQueued->execute();
    }

    /**
     * Read the changes of Odoo.
     *
     * @return void
     */
    private function poll(): void
    {
        try {
            $recorded = $this->syncStatus->execute();
        } catch (\Exception $e) {
            $this->logger->error('order status poll failed: ' . $e->getMessage(), ['exception' => $e]);
            return;
        }

        if (!$recorded) {
            return;
        }

        $this->logger->info('order changes reported', ['rows' => $recorded]);
    }
}
