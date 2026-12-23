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

namespace MageTips\Odoo\Logger;

use Monolog\Logger as MonologLogger;

/**
 * Logger of the Odoo connector. Injected wherever the module logs.
 *
 * It extends Monolog directly: Magento's logger would also copy every line into system.log and debug.log.
 *
 * @since 1.0.0
 */
class Logger extends MonologLogger
{
}
