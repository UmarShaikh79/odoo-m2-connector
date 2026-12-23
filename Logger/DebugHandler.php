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

/**
 * Writes the Odoo calls to var/log/magetips_odoo_debug.log.
 *
 * @since 1.0.0
 */
class DebugHandler extends Handler
{
    /**
     * @var string
     */
    protected $fileName = '/var/log/magetips_odoo_debug.log';
}
