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

use MageTips\Odoo\Exception\AlertException;
use MageTips\Odoo\Service\Alert\SendDeadRowAlertService;
use Psr\Log\LoggerInterface;

/**
 * Cron job that emails failed exports.
 *
 * @since 1.0.0
 */
class SendAlerts
{
    /** @var \MageTips\Odoo\Service\Alert\SendDeadRowAlertService */
    private $sendAlert;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param SendDeadRowAlertService $sendAlert
     * @param LoggerInterface $logger
     */
    public function __construct(
        SendDeadRowAlertService $sendAlert,
        LoggerInterface $logger
    ) {
        $this->sendAlert = $sendAlert;
        $this->logger = $logger;
    }

    /**
     * Send an alert if one is due.
     *
     * @return void
     */
    public function execute(): void
    {
        try {
            $reported = $this->sendAlert->execute();
        } catch (AlertException $e) {
            $this->logger->error($e->getMessage());
            return;
        }

        if (!$reported) {
            return;
        }

        $this->logger->info('alert email sent', ['failed_exports' => $reported]);
    }
}
