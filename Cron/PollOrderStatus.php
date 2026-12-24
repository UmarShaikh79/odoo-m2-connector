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
use Psr\Log\LoggerInterface;

/**
 * Cron job that reports order changes made in Odoo.
 *
 * @since 1.0.0
 */
class PollOrderStatus
{
    /** @var \MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService */
    private $syncStatus;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param \MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService $syncStatus
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        SyncOrderStatusService $syncStatus,
        LoggerInterface $logger
    ) {
        $this->syncStatus = $syncStatus;
        $this->logger = $logger;
    }

    /**
     * Check for changes if the report is on.
     *
     * @return void
     */
    public function execute(): void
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
