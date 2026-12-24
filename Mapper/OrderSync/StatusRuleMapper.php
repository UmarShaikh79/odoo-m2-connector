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

namespace MageTips\Odoo\Mapper\OrderSync;

use MageTips\Odoo\Data\OrderSync\StatusRule;
use MageTips\Odoo\System\Config\Source\SyncAction;

/**
 * Turns a configured row into a rule.
 *
 * @since 1.0.0
 */
class StatusRuleMapper
{
    /**
     * Map one row.
     *
     * @param array $row
     * @return StatusRule
     */
    public function map(array $row): StatusRule
    {
        $rule = new StatusRule();
        $rule->setAction((string)($row['action'] ?? SyncAction::REPORT));
        $rule->setStatus((string)($row['status'] ?? ''));
        $rule->setComment((bool)($row['comment'] ?? true));
        $rule->setNotify((bool)($row['notify'] ?? false));

        return $rule;
    }
}
