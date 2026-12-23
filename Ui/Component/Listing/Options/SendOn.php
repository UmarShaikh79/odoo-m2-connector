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
 * When a value is sent.
 *
 * @since 1.0.0
 */
class SendOn implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => MappingInterface::SEND_ON_CREATE, 'label' => __('When created')],
            ['value' => MappingInterface::SEND_ON_UPDATE, 'label' => __('Existing only')],
            ['value' => MappingInterface::SEND_ALWAYS, 'label' => __('Always')],
        ];
    }
}
