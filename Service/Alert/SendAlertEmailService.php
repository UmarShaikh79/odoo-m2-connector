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

use Magento\Framework\App\Area;
use Magento\Framework\Escaper;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\Store;
use MageTips\Odoo\Data\Alert\Digest;
use MageTips\Odoo\Exception\AlertException;
use MageTips\Odoo\System\AlertConfig;

/**
 * Sends one alert email.
 *
 * @since 1.0.0
 */
class SendAlertEmailService
{
    /** @var \Magento\Framework\Mail\Template\TransportBuilder */
    private $transportBuilder;

    /** @var \MageTips\Odoo\System\AlertConfig */
    private $config;

    /** @var \Magento\Framework\Escaper */
    private $escaper;

    /**
     * @param TransportBuilder $transportBuilder
     * @param AlertConfig $config
     * @param Escaper $escaper
     */
    public function __construct(
        TransportBuilder $transportBuilder,
        AlertConfig $config,
        Escaper $escaper
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->config = $config;
        $this->escaper = $escaper;
    }

    /**
     * Send the failed exports to the recipients.
     *
     * @param string[] $recipients
     * @param Digest $digest
     * @return void
     * @throws AlertException
     */
    public function execute(array $recipients, Digest $digest): void
    {
        $rows = $this->getTemplateRows($digest);
        try {
            $this->transportBuilder->setTemplateIdentifier($this->config->getTemplate());
            $this->transportBuilder->setTemplateOptions(
                ['area' => Area::AREA_ADMINHTML, 'store' => Store::DEFAULT_STORE_ID]
            );
            $this->transportBuilder->setTemplateVars(
                ['rows' => $rows, 'shown' => count($rows), 'total' => $digest->getTotal()]
            );
            $this->transportBuilder->setFromByScope($this->config->getSender());
            $this->transportBuilder->addTo($recipients);
            $this->transportBuilder->getTransport()->sendMessage();
        } catch (\Exception $e) {
            throw new AlertException(__('The alert email was not sent: %1', $e->getMessage()), $e);
        }
    }

    /**
     * Get the rows as safe text for the template.
     *
     * @param Digest $digest
     * @return array<int, array<string, string>>
     */
    private function getTemplateRows(Digest $digest): array
    {
        $rows = [];
        foreach ($digest->getRows() as $row) {
            $rows[] = [
                'type' => $this->escape((string)$row->getType()),
                'reference' => $this->escape((string)$row->getReference()),
                'error' => $this->escape((string)$row->getError()),
            ];
        }

        return $rows;
    }

    /**
     * Make text from Odoo harmless in an HTML email template.
     *
     * @param string $value
     * @return string
     */
    private function escape(string $value): string
    {
        $html = (string)$this->escaper->escapeHtml($value);

        // A brace could otherwise be read as a template directive.
        return str_replace('{', '&#123;', $html);
    }
}
