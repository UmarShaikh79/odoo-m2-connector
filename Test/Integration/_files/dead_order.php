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

use Magento\TestFramework\Helper\Bootstrap;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;

// An order whose export was given up.
$queue = Bootstrap::getObjectManager()->create(OrderQueueService::class);
$queue->register(601, 'IT-601');
$queue->markDead(601, 1, 'broken');
