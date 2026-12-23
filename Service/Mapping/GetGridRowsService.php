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

namespace MageTips\Odoo\Service\Mapping;

use MageTips\Odoo\Data\Mapping\Scope;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Mapper\Mapping\GridRowMapper;
use MageTips\Odoo\Mapper\Mapping\LockedRowMapper;

/**
 * Gets the grid rows of an entity: locked fields first, then the mappings of the level.
 *
 * @since 1.0.0
 */
class GetGridRowsService
{
    /** @var \MageTips\Odoo\Service\Mapping\ResolveMappingsService */
    private $resolveMappings;

    /** @var \MageTips\Odoo\Mapper\Mapping\LockedRowMapper */
    private $lockedRowMapper;

    /** @var \MageTips\Odoo\Mapper\Mapping\GridRowMapper */
    private $rowMapper;

    /**
     * @param ResolveMappingsService $resolveMappings
     * @param LockedRowMapper $lockedRowMapper
     * @param GridRowMapper $rowMapper
     */
    public function __construct(
        ResolveMappingsService $resolveMappings,
        LockedRowMapper $lockedRowMapper,
        GridRowMapper $rowMapper
    ) {
        $this->resolveMappings = $resolveMappings;
        $this->lockedRowMapper = $lockedRowMapper;
        $this->rowMapper = $rowMapper;
    }

    /**
     * Get the rows.
     *
     * @param string $entityType
     * @param Scope $scope
     * @return array[]
     * @throws MappingException
     */
    public function execute(string $entityType, Scope $scope): array
    {
        $rows = $this->lockedRowMapper->map($entityType);
        $mappings = $this->resolveMappings->executeForLevel($entityType, $scope->getScope(), $scope->getScopeId());
        foreach ($mappings as $mapping) {
            $rows[] = $this->rowMapper->map($mapping, $scope);
        }

        return $rows;
    }
}
