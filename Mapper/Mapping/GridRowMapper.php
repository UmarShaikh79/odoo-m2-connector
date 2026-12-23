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
use MageTips\Odoo\Data\Mapping\Scope;

/**
 * Turns a mapping into a grid row.
 *
 * @since 1.0.0
 */
class GridRowMapper
{
    /**
     * Map the mapping, seen from one store level.
     *
     * @param MappingInterface $mapping
     * @param Scope $scope
     * @return array
     */
    public function map(MappingInterface $mapping, Scope $scope): array
    {
        $isFixed = $mapping->getSourceType() === MappingInterface::SOURCE_STATIC;
        $isOwnLevel = $mapping->getScope() === $scope->getScope() && $mapping->getScopeId() === $scope->getScopeId();

        return [
            'row_id' => (string)$mapping->getEntityId(),
            'entity_id' => $mapping->getEntityId(),
            'entity_type' => $mapping->getEntityType(),
            'odoo_field' => $mapping->getOdooField(),
            'magento_source' => $isFixed ? '' : (string)$mapping->getMagentoField(),
            'source_type' => $mapping->getSourceType(),
            'conversion' => $mapping->getConversion() ?: MappingInterface::AS_TEXT,
            'default_value' => (string)$mapping->getDefaultValue(),
            'is_required' => (int)$mapping->getIsRequired(),
            'send_on' => $mapping->getSendOn(),
            'is_active' => (int)$mapping->getIsActive(),
            'level' => $mapping->getScope(),
            'is_locked' => false,
            'is_own_level' => $isOwnLevel,
        ];
    }
}
