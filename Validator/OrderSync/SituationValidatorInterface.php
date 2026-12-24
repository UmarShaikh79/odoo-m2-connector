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

namespace MageTips\Odoo\Validator\OrderSync;

use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Decides what one situation of an Odoo order means for the Magento order.
 *
 * @since 1.0.0
 */
interface SituationValidatorInterface
{
    /**
     * Check the change. Nothing is changed.
     *
     * @param OrderInterface $order
     * @param OdooOrderSnapshot $snapshot
     * @return Decision
     */
    public function validate(OrderInterface $order, OdooOrderSnapshot $snapshot): Decision;
}
