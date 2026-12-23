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

use MageTips\Odoo\Service\Export\Order\RequeueOrderService;
use MageTips\Odoo\System\Config;

/**
 * Cron job that publishes orders which are due.
 *
 * @since 1.0.0
 */
class RequeueOrders
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Export\Order\RequeueOrderService */
    private $requeuer;

    /**
     * @param Config $config
     * @param RequeueOrderService $requeuer
     */
    public function __construct(
        Config $config,
        RequeueOrderService $requeuer
    ) {
        $this->config = $config;
        $this->requeuer = $requeuer;
    }

    /**
     * Publish due orders if the connector is enabled.
     *
     * @return void
     */
    public function execute(): void
    {
        if ($this->config->isEnabled()) {
            $this->requeuer->execute();
        }
    }
}
