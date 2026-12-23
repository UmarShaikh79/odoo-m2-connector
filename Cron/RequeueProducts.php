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

use MageTips\Odoo\Service\Export\Product\RequeueProductsService;
use MageTips\Odoo\System\Config;

/**
 * Cron entry of the product retries.
 *
 * @since 1.0.0
 */
class RequeueProducts
{
    /** @var Config */
    private $config;

    /** @var RequeueProductsService */
    private $requeuer;

    /**
     * @param Config $config
     * @param RequeueProductsService $requeuer
     */
    public function __construct(
        Config $config,
        RequeueProductsService $requeuer
    ) {
        $this->config = $config;
        $this->requeuer = $requeuer;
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

        if ($this->config->isProductExportEnabled()) {
            $this->requeuer->execute();
        }
    }
}
