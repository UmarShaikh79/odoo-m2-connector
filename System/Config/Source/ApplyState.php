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
 * How far writing a change to the order is.
 *
 * @since 1.0.0
 */
class ApplyState implements OptionSourceInterface
{
    public const WAITING = 'waiting';
    public const QUEUED = 'queued';
    public const PROCESSING = 'processing';
    public const DONE = 'done';
    public const FAILED = 'failed';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::WAITING, 'label' => __('Waiting while held')],
            ['value' => self::QUEUED, 'label' => __('Queued')],
            ['value' => self::PROCESSING, 'label' => __('Processing')],
            ['value' => self::DONE, 'label' => __('Written to the order')],
            ['value' => self::FAILED, 'label' => __('Failed')],
        ];
    }
}
