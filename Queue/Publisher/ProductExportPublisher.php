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
 * Publishes a product that has to be sent to Odoo.
 *
 * @since 1.0.0
 */
class ProductExportPublisher
{
    public const TOPIC = 'magetips.odoo.product.export';

    /** @var PublisherInterface */
    private $publisher;

    /** @var Json */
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
     * Publish one product.
     *
     * @param int $productId
     * @return void
     */
    public function publish(int $productId): void
    {
        $message = $this->json->serialize(['product_id' => $productId]);
        $this->publisher->publish(self::TOPIC, $message);
    }
}
