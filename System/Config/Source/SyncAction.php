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

namespace MageTips\Odoo\System\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * What to do about a situation.
 *
 * @since 1.0.0
 */
class SyncAction implements OptionSourceInterface
{
    public const REPORT = 'report';
    public const IGNORE = 'ignore';
    public const UPDATE = 'update';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::REPORT, 'label' => __('Report only')],
            ['value' => self::IGNORE, 'label' => __('Ignore')],
            ['value' => self::UPDATE, 'label' => __('Update order')],
        ];
    }
}
