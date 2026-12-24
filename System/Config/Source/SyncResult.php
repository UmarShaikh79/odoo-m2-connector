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
 * What would happen to a change from Odoo.
 *
 * @since 1.0.0
 */
class SyncResult implements OptionSourceInterface
{
    public const APPLY = 'apply';
    public const IGNORE = 'ignore';
    public const TOLERATE = 'tolerate';
    public const HOLD = 'hold';
    public const APPROVED = 'approved';
    public const DISMISSED = 'dismissed';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::APPLY, 'label' => __('Would apply')],
            ['value' => self::IGNORE, 'label' => __('Nothing to do')],
            ['value' => self::TOLERATE, 'label' => __('Would apply, small difference')],
            ['value' => self::HOLD, 'label' => __('Held for review')],
            ['value' => self::APPROVED, 'label' => __('Approved')],
            ['value' => self::DISMISSED, 'label' => __('Dismissed')],
        ];
    }
}
