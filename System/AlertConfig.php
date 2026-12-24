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

namespace MageTips\Odoo\System;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the email alert settings.
 *
 * @since 1.0.0
 */
class AlertConfig
{
    public const XML_PATH_ENABLED = 'magetips_odoo/alerts/enabled';
    public const XML_PATH_RECIPIENTS = 'magetips_odoo/alerts/recipients';
    public const XML_PATH_QUEUES = 'magetips_odoo/alerts/queues';
    public const XML_PATH_INTERVAL = 'magetips_odoo/alerts/interval_minutes';
    public const XML_PATH_SENDER = 'magetips_odoo/alerts/sender';
    public const XML_PATH_TEMPLATE = 'magetips_odoo/alerts/email_template';

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Are alerts switched on?
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Get the addresses to alert, as entered.
     *
     * @return string[]
     */
    public function getRecipients(): array
    {
        return $this->getList(self::XML_PATH_RECIPIENTS);
    }

    /**
     * Get the queues to report.
     *
     * @return string[]
     */
    public function getQueues(): array
    {
        return $this->getList(self::XML_PATH_QUEUES);
    }

    /**
     * Get the shortest time between two emails.
     *
     * @return int
     */
    public function getIntervalMinutes(): int
    {
        return max(0, (int)$this->scopeConfig->getValue(self::XML_PATH_INTERVAL));
    }

    /**
     * Get the email identity the alert is sent from.
     *
     * @return string
     */
    public function getSender(): string
    {
        return (string)$this->scopeConfig->getValue(self::XML_PATH_SENDER);
    }

    /**
     * Get the email template ID.
     *
     * @return string
     */
    public function getTemplate(): string
    {
        return (string)$this->scopeConfig->getValue(self::XML_PATH_TEMPLATE);
    }

    /**
     * Read a comma separated setting.
     *
     * @param string $path
     * @return string[]
     */
    private function getList(string $path): array
    {
        $parts = explode(',', (string)$this->scopeConfig->getValue($path));
        $values = array_map('trim', $parts);

        return array_values(array_filter($values, 'strlen'));
    }
}
