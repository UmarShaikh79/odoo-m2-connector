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
 * Export queues that can send an alert.
 *
 * @since 1.0.0
 */
class AlertQueue implements OptionSourceInterface
{
    public const ORDERS = 'orders';
    public const PRODUCTS = 'products';
    public const ADJUSTMENTS = 'adjustments';
    public const HELD_CHANGES = 'held_changes';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::ORDERS, 'label' => __('Orders')],
            ['value' => self::PRODUCTS, 'label' => __('Products')],
            ['value' => self::ADJUSTMENTS, 'label' => __('Credit memos and cancellations')],
            ['value' => self::HELD_CHANGES, 'label' => __('Changes from Odoo held for review')],
        ];
    }
}
