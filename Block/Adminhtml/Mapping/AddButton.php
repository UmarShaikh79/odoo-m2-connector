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

namespace MageTips\Odoo\Block\Adminhtml\Mapping;

/**
 * Opens an empty mapping form.
 *
 * @since 1.0.0
 */
class AddButton extends GridButton
{
    /**
     * @inheritdoc
     */
    public function getButtonData()
    {
        return $this->getLinkButton(__('Add mapping'), 'edit', 40, 'primary');
    }
}
