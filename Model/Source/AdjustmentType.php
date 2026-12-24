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
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface;

/**
 * Kinds of changes in the refund log.
 *
 * @since 1.0.0
 */
class AdjustmentType implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => AdjustmentQueueRepositoryInterface::CREDITMEMO, 'label' => __('Credit memo')],
            ['value' => AdjustmentQueueRepositoryInterface::CANCEL_ITEMS, 'label' => __('Partial cancellation')],
        ];
    }
}
