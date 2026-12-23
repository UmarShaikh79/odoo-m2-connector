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
 * Where a value comes from.
 *
 * @since 1.0.0
 */
class SourceType implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'connector', 'label' => __('Connector')],
            ['value' => MappingInterface::SOURCE_ORDER_COLUMN, 'label' => __('Order field')],
            ['value' => MappingInterface::SOURCE_ATTRIBUTE, 'label' => __('Customer attribute')],
            ['value' => MappingInterface::SOURCE_EXTENSION, 'label' => __('Extension attribute')],
            ['value' => MappingInterface::SOURCE_ADDRESS_COLUMN, 'label' => __('Address field')],
            ['value' => MappingInterface::SOURCE_ITEM_COLUMN, 'label' => __('Order item field')],
            ['value' => MappingInterface::SOURCE_PRODUCT, 'label' => __('Product attribute')],
            ['value' => MappingInterface::SOURCE_STATIC, 'label' => __('Fixed value')],
        ];
    }
}
