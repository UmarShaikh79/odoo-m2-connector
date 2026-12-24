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
 * What can have happened to an order in Odoo.
 *
 * @since 1.0.0
 */
class OdooSituation implements OptionSourceInterface
{
    public const CONFIRMED = 'confirmed';
    public const PARTLY_DELIVERED = 'partly_delivered';
    public const DELIVERED = 'delivered';
    public const INVOICED = 'invoiced';
    public const PARTLY_PAID = 'partly_paid';
    public const PAID = 'paid';
    public const CREDIT_NOTE = 'credit_note';
    public const CANCELLED = 'cancelled';
    public const LINES_CHANGED = 'lines_changed';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::CONFIRMED, 'label' => __('Order confirmed')],
            ['value' => self::PARTLY_DELIVERED, 'label' => __('Partly delivered')],
            ['value' => self::DELIVERED, 'label' => __('Delivered')],
            ['value' => self::INVOICED, 'label' => __('Invoice posted')],
            ['value' => self::PARTLY_PAID, 'label' => __('Partly paid')],
            ['value' => self::PAID, 'label' => __('Paid')],
            ['value' => self::CREDIT_NOTE, 'label' => __('Credit note posted')],
            ['value' => self::CANCELLED, 'label' => __('Cancelled')],
            ['value' => self::LINES_CHANGED, 'label' => __('Order total changed')],
        ];
    }
}
