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

namespace MageTips\Odoo\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * Odoo is unreachable or temporarily failing. Worth retrying.
 *
 * @since 1.0.0
 */
class TransientException extends LocalizedException
{
}
