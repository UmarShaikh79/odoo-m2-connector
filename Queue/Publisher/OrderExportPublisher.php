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

/**
 * Puts an order on the export queue.
 *
 * The message carries only the order id; the consumer loads the order itself,
 * so it always works with current data.
 *
 * @since 1.0.0
 */
class OrderExportPublisher
{
    /** Queue topic for order export and cancellation. */
    public const TOPIC = 'magetips.odoo.order.export';

    /** @var \Magento\Framework\MessageQueue\PublisherInterface */
    private $publisher;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /**
     * @param PublisherInterface $publisher
     * @param Json $json
     */
    public function __construct(
        PublisherInterface $publisher,
        Json $json
    ) {
        $this->publisher = $publisher;
        $this->json = $json;
    }

    /**
     * Publish one order to the queue.
     *
     * @param int $orderId
     * @return void
     */
    public function publish(int $orderId): void
    {
        $message = $this->json->serialize(['order_id' => $orderId]);
        $this->publisher->publish(self::TOPIC, $message);
    }
}
