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

namespace MageTips\Odoo\Ui\Component\Listing\Options;

use Magento\Framework\Data\OptionSourceInterface;
use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * How a value is converted.
 *
 * @since 1.0.0
 */
class SendAs implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => MappingInterface::AS_TEXT, 'label' => __('Text')],
            ['value' => MappingInterface::AS_INTEGER, 'label' => __('Whole number or Odoo ID')],
            ['value' => MappingInterface::AS_DECIMAL, 'label' => __('Decimal number')],
            ['value' => MappingInterface::AS_BOOLEAN, 'label' => __('Yes/No')],
            ['value' => MappingInterface::AS_DATE, 'label' => __('Date')],
            ['value' => MappingInterface::AS_DATETIME, 'label' => __('Date and time')],
            ['value' => 'lines', 'label' => __('Order lines')],
        ];
    }
}
