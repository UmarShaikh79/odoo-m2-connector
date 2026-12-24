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

namespace MageTips\Odoo\Service\Alert;

use Magento\Framework\FlagManager;
use MageTips\Odoo\Model\ResourceModel\DeadRowResource;
use MageTips\Odoo\System\AlertConfig;
use MageTips\Odoo\Validator\AlertRecipientValidator;
use Psr\Log\LoggerInterface;

/**
 * Emails the exports that died since the last alert.
 *
 * @since 1.0.0
 */
class SendDeadRowAlertService
{
    /** Rows that died before this time are already covered. */
    public const SINCE_FLAG = 'magetips_odoo_alert_since';

    /** When the last email was sent. */
    public const SENT_FLAG = 'magetips_odoo_alert_sent_at';

    /** @var \MageTips\Odoo\System\AlertConfig */
    private $config;

    /** @var \Magento\Framework\FlagManager */
    private $flagManager;

    /** @var \MageTips\Odoo\Model\ResourceModel\DeadRowResource */
    private $resource;

    /** @var \MageTips\Odoo\Validator\AlertRecipientValidator */
    private $recipientValidator;

    /** @var \MageTips\Odoo\Service\Alert\CollectDeadRowsService */
    private $collectDeadRows;

    /** @var \MageTips\Odoo\Service\Alert\SendAlertEmailService */
    private $sendAlertEmail;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param AlertConfig $config
     * @param FlagManager $flagManager
     * @param DeadRowResource $resource
     * @param AlertRecipientValidator $recipientValidator
     * @param CollectDeadRowsService $collectDeadRows
     * @param SendAlertEmailService $sendAlertEmail
     * @param LoggerInterface $logger
     */
    public function __construct(
        AlertConfig $config,
        FlagManager $flagManager,
        DeadRowResource $resource,
        AlertRecipientValidator $recipientValidator,
        CollectDeadRowsService $collectDeadRows,
        SendAlertEmailService $sendAlertEmail,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->flagManager = $flagManager;
        $this->resource = $resource;
        $this->recipientValidator = $recipientValidator;
        $this->collectDeadRows = $collectDeadRows;
        $this->sendAlertEmail = $sendAlertEmail;
        $this->logger = $logger;
    }

    /**
     * Send an alert if one is due.
     *
     * @return int Failed exports reported
     * @throws \MageTips\Odoo\Exception\AlertException
     */
    public function execute(): int
    {
        if (!$this->config->isEnabled()) {
            $this->forget();
            return 0;
        }

        $now = $this->resource->now();
        $since = (string)$this->flagManager->getFlagData(self::SINCE_FLAG);
        if ($since === '') {
            // First run after switching on: failures from before are not reported.
            $this->flagManager->saveFlag(self::SINCE_FLAG, $now);
            return 0;
        }

        if ($this->isTooSoon($now)) {
            return 0;
        }

        $recipients = $this->recipientValidator->filter($this->config->getRecipients());
        if (empty($recipients)) {
            $this->logger->warning('email alerts are on but have no valid recipient');
            return 0;
        }

        $digest = $this->collectDeadRows->execute($this->config->getQueues(), $since, $now);
        $total = (int)$digest->getTotal();
        if ($total === 0) {
            $this->flagManager->saveFlag(self::SINCE_FLAG, $now);
            return 0;
        }

        // Throws when sending fails, so the same rows are tried again on the next run.
        $this->sendAlertEmail->execute($recipients, $digest);
        $this->flagManager->saveFlag(self::SINCE_FLAG, $now);
        $this->flagManager->saveFlag(self::SENT_FLAG, $now);

        return $total;
    }

    /**
     * Was the last email sent too recently for another one?
     *
     * @param string $now
     * @return bool
     */
    private function isTooSoon(string $now): bool
    {
        $sentAt = (string)$this->flagManager->getFlagData(self::SENT_FLAG);
        if ($sentAt === '') {
            return false;
        }

        $waited = strtotime($now) - strtotime($sentAt);

        return $waited < $this->config->getIntervalMinutes() * 60;
    }

    /**
     * Drop the markers, so switching on again starts from that moment.
     *
     * @return void
     */
    private function forget(): void
    {
        if ($this->flagManager->getFlagData(self::SINCE_FLAG) === null) {
            return;
        }

        $this->flagManager->deleteFlag(self::SINCE_FLAG);
        $this->flagManager->deleteFlag(self::SENT_FLAG);
    }
}
