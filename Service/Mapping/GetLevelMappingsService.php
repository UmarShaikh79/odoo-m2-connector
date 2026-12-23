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

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Data\Mapping\Scope;

/**
 * Gets the mappings saved at one level, without inherited ones.
 *
 * @since 1.0.0
 */
class GetLevelMappingsService
{
    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /**
     * @param MappingRepositoryInterface $repository
     * @param SearchCriteriaBuilder $criteriaBuilder
     */
    public function __construct(
        MappingRepositoryInterface $repository,
        SearchCriteriaBuilder $criteriaBuilder
    ) {
        $this->repository = $repository;
        $this->criteriaBuilder = $criteriaBuilder;
    }

    /**
     * Get the mappings, keyed by Odoo field.
     *
     * @param string $entityType
     * @param Scope $scope
     * @return MappingInterface[]
     */
    public function execute(string $entityType, Scope $scope): array
    {
        $this->criteriaBuilder->addFilter(MappingInterface::ENTITY_TYPE, $entityType);
        $this->criteriaBuilder->addFilter(MappingInterface::SCOPE, $scope->getScope());
        $this->criteriaBuilder->addFilter(MappingInterface::SCOPE_ID, $scope->getScopeId());
        $criteria = $this->criteriaBuilder->create();
        $mappings = [];
        foreach ($this->repository->getList($criteria)->getItems() as $mapping) {
            $mappings[$mapping->getOdooField()] = $mapping;
        }

        return $mappings;
    }
}
