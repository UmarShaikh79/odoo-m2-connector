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
 * The level a row comes from.
 *
 * @since 1.0.0
 */
class Level implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'locked', 'label' => __('Built in')],
            ['value' => MappingInterface::DEFAULT_LEVEL, 'label' => __('Default')],
            ['value' => MappingInterface::WEBSITE_LEVEL, 'label' => __('Website')],
            ['value' => MappingInterface::STORE_LEVEL, 'label' => __('Store view')],
        ];
    }
}
