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

namespace MageTips\Odoo\Mapper\Mapping;

use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * Turns what a request says about the entity into a known entity.
 *
 * @since 1.0.0
 */
class EntityMapper
{
    /**
     * Get the entity.
     *
     * @param string $requested Entity or list action
     * @return string The order when the request names nothing known
     */
    public function map(string $requested): string
    {
        if (isset(MappingInterface::ODOO_MODELS[$requested])) {
            return $requested;
        }

        $entity = array_search($requested, MappingInterface::LIST_ACTIONS, true);

        return $entity ?: MappingInterface::ORDER;
    }
}
