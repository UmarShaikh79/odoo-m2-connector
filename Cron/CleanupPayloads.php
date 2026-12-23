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

use MageTips\Odoo\Service\Payload\CleanupPayloadService;
use Psr\Log\LoggerInterface;

/**
 * Daily cleanup of stored payloads.
 *
 * @since 1.0.0
 */
class CleanupPayloads
{
    /** @var \MageTips\Odoo\Service\Payload\CleanupPayloadService */
    private $cleanup;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param CleanupPayloadService $cleanup
     * @param LoggerInterface $logger
     */
    public function __construct(
        CleanupPayloadService $cleanup,
        LoggerInterface $logger
    ) {
        $this->cleanup = $cleanup;
        $this->logger = $logger;
    }

    /**
     * Run the cleanup.
     *
     * @return void
     */
    public function execute(): void
    {
        $deleted = $this->cleanup->execute();
        if (!$deleted) {
            return;
        }

        $this->logger->info('old payloads deleted', ['rows' => $deleted]);
    }
}
