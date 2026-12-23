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
 * Puts changes coming from Odoo on the queue.
 *
 * @since 1.0.0
 */
class InboundPublisher
{
    public const TOPIC_STOCK = 'magetips.odoo.inbound.stock';
    public const TOPIC_SHIPMENT = 'magetips.odoo.inbound.shipment';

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
     * Publish one change.
     *
     * @param string $topic
     * @param array $payload
     * @return void
     */
    public function publish(string $topic, array $payload): void
    {
        $this->publisher->publish($topic, $this->json->serialize($payload));
    }
}
