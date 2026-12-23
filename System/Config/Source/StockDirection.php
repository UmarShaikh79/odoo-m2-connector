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
 * Who owns the stock quantities.
 *
 * @since 1.0.0
 */
class StockDirection implements OptionSourceInterface
{
    public const OFF = 'off';
    public const ODOO_TO_MAGENTO = 'odoo_to_magento';
    public const MAGENTO_TO_ODOO = 'magento_to_odoo';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::OFF, 'label' => __('Off')],
            ['value' => self::ODOO_TO_MAGENTO, 'label' => __('Odoo to Magento')],
            ['value' => self::MAGENTO_TO_ODOO, 'label' => __('Magento to Odoo')],
        ];
    }
}
