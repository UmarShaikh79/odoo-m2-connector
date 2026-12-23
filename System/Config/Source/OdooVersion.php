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
use MageTips\Odoo\System\Config;

/**
 * The Odoo versions the connector supports.
 *
 * @since 1.0.0
 */
class OdooVersion implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return array_map(
            fn (int $version): array => ['value' => $version, 'label' => 'Odoo ' . $version],
            Config::ODOO_VERSIONS
        );
    }
}
