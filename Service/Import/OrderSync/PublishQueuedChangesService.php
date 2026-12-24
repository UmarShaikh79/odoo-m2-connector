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

namespace MageTips\Odoo\Service\Import\OrderSync;

use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Queue\Publisher\OrderStatusPublisher;
use MageTips\Odoo\System\OrderSyncConfig;

/**
 * Publishes the changes that wait to be written.
 *
 * @since 1.0.0
 */
class PublishQueuedChangesService
{
    private const STALE_MINUTES = 10;
    private const BATCH_SIZE = 200;

    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \MageTips\Odoo\Queue\Publisher\OrderStatusPublisher */
    private $publisher;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \MageTips\Odoo\Queue\Publisher\OrderStatusPublisher $publisher
     */
    public function __construct(
        OrderSyncConfig $config,
        StatusChangeResource $resource,
        OrderStatusPublisher $publisher
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->publisher = $publisher;
    }

    /**
     * Publish every queued change.
     *
     * @return void
     */
    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        $this->resource->releaseStale(self::STALE_MINUTES);
        foreach ($this->resource->fetchQueuedIds(self::BATCH_SIZE) as $id) {
            $this->publisher->publish($id);
        }
    }
}
