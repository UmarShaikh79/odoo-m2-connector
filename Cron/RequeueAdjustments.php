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

use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;
use MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher;
use MageTips\Odoo\System\Config;

/**
 * Publishes due credit memos and partial cancellations again.
 *
 * @since 1.0.0
 */
class RequeueAdjustments
{
    private const STALE_MINUTES = 30;
    private const LIMIT = 500;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher */
    private $publisher;

    /**
     * @param Config $config
     * @param AdjustmentQueueRepositoryInterface $repository
     * @param AdjustmentExportPublisher $publisher
     */
    public function __construct(
        Config $config,
        AdjustmentQueueRepositoryInterface $repository,
        AdjustmentExportPublisher $publisher
    ) {
        $this->config = $config;
        $this->repository = $repository;
        $this->publisher = $publisher;
    }

    /**
     * Run it.
     *
     * @return void
     */
    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        foreach ($this->repository->getDueIds(self::STALE_MINUTES, self::LIMIT) as $id) {
            $this->publisher->publish($id);
        }
    }
}
