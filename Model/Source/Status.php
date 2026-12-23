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

namespace MageTips\Odoo\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use MageTips\Odoo\Api\Data\MessageLogInterface;

/**
 * Status options of the export log grid.
 *
 * @since 1.0.0
 */
class Status implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => MessageLogInterface::PENDING, 'label' => __('Pending (not yet published)')],
            ['value' => MessageLogInterface::PROCESSING, 'label' => __('Processing')],
            ['value' => MessageLogInterface::RETRY, 'label' => __('Retry scheduled')],
            ['value' => MessageLogInterface::SUCCESS, 'label' => __('Exported')],
            ['value' => MessageLogInterface::CANCELLED, 'label' => __('Cancelled')],
            ['value' => MessageLogInterface::DEAD, 'label' => __('Dead (needs attention)')],
        ];
    }
}
