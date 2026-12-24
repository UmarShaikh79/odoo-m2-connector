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
 * Publishes one order update.
 *
 * @since 1.0.0
 */
class OrderStatusPublisher
{
    public const TOPIC = 'magetips.odoo.order.status';

    /** @var \Magento\Framework\MessageQueue\PublisherInterface */
    private $publisher;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param \Magento\Framework\MessageQueue\PublisherInterface $publisher
     * @param \Magento\Framework\Serialize\Serializer\Json $json
     * @param \Psr\Log\LoggerInterface $logger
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
     * Publish the row ID. A broker problem is logged; cron publishes again.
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
            $this->logger->error('could not publish: ' . $e->getMessage(), ['change_id' => $id]);
        }
    }
}
