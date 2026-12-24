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

namespace MageTips\Odoo\Queue\Publisher;

use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

/**
 * Publishes credit memos and partial cancellations.
 *
 * @since 1.0.0
 */
class AdjustmentExportPublisher
{
    public const TOPIC = 'magetips.odoo.adjustment.export';

    /** @var \Magento\Framework\MessageQueue\PublisherInterface */
    private $publisher;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param PublisherInterface $publisher
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        PublisherInterface $publisher,
        Json $json,
        LoggerInterface $logger
    ) {
        $this->publisher = $publisher;
        $this->json = $json;
        $this->logger = $logger;
    }

    /**
     * Publish one row. If the broker is down, the cron publishes it later.
     *
     * @param int $id
     * @return void
     */
    public function publish(int $id): void
    {
        try {
            $message = $this->json->serialize(['id' => $id]);
            $this->publisher->publish(self::TOPIC, $message);
        } catch (\Throwable $e) {
            $this->logger->error('could not publish: ' . $e->getMessage(), ['adjustment_id' => $id]);
        }
    }
}
