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
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Exception\MappingException;

/**
 * Gets the mappings that apply to a store: default, then website, then store view.
 *
 * @since 1.0.0
 */
class ResolveMappingsService
{
    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private $storeManager;

    /**
     * @param MappingRepositoryInterface $repository
     * @param SearchCriteriaBuilder $criteriaBuilder
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        MappingRepositoryInterface $repository,
        SearchCriteriaBuilder $criteriaBuilder,
        StoreManagerInterface $storeManager
    ) {
        $this->repository = $repository;
        $this->criteriaBuilder = $criteriaBuilder;
        $this->storeManager = $storeManager;
    }

    /**
     * Get the active mappings of an entity for one store.
     *
     * @param string $entityType
     * @param int $storeId
     * @return MappingInterface[]
     * @throws MappingException
     */
    public function execute(string $entityType, int $storeId): array
    {
        return $this->onlyActive($this->executeForLevel($entityType, MappingInterface::STORE_LEVEL, $storeId));
    }

    /**
     * Get everything that applies to one level, switched off mappings included.
     *
     * A more specific level replaces the same Odoo field.
     *
     * @param string $entityType
     * @param string $scope
     * @param int $scopeId
     * @return MappingInterface[]
     * @throws MappingException
     */
    public function executeForLevel(string $entityType, string $scope, int $scopeId): array
    {
        $rows = $this->getRows($entityType);
        $resolved = [];
        foreach ($this->getLevels($scope, $scopeId) as $level => $levelId) {
            $resolved = array_replace($resolved, $this->getLevel($rows, $level, $levelId));
        }

        return array_values($resolved);
    }

    /**
     * Get the levels that lead to the requested one, the least specific first.
     *
     * @param string $scope
     * @param int $scopeId
     * @return array<string, int>
     * @throws MappingException
     */
    private function getLevels(string $scope, int $scopeId): array
    {
        $levels = [MappingInterface::DEFAULT_LEVEL => 0];
        if ($scope === MappingInterface::WEBSITE_LEVEL) {
            $levels[MappingInterface::WEBSITE_LEVEL] = $scopeId;
        }

        if ($scope === MappingInterface::STORE_LEVEL) {
            $levels[MappingInterface::WEBSITE_LEVEL] = $this->getWebsiteId($scopeId);
            $levels[MappingInterface::STORE_LEVEL] = $scopeId;
        }

        return $levels;
    }

    /**
     * Get every mapping of an entity.
     *
     * @param string $entityType
     * @return MappingInterface[]
     */
    private function getRows(string $entityType): array
    {
        $this->criteriaBuilder->addFilter(MappingInterface::ENTITY_TYPE, $entityType);
        $criteria = $this->criteriaBuilder->create();

        return $this->repository->getList($criteria)->getItems();
    }

    /**
     * Get the website of a store.
     *
     * @param int $storeId
     * @return int
     * @throws MappingException
     */
    private function getWebsiteId(int $storeId): int
    {
        try {
            return (int)$this->storeManager->getStore($storeId)->getWebsiteId();
        } catch (NoSuchEntityException $e) {
            throw new MappingException(__('Store %1 does not exist', $storeId), $e);
        }
    }

    /**
     * Get the mappings of one level, keyed by their target.
     *
     * @param MappingInterface[] $rows
     * @param string $scope
     * @param int $scopeId
     * @return array<string, MappingInterface>
     */
    private function getLevel(array $rows, string $scope, int $scopeId): array
    {
        $level = [];
        foreach ($rows as $row) {
            if ($row->getScope() !== $scope) {
                continue;
            }

            if ($row->getScopeId() !== $scopeId) {
                continue;
            }

            $key = $row->getDirection() . '/' . $row->getOdooModel() . '/' . $row->getOdooField();
            $level[$key] = $row;
        }

        return $level;
    }

    /**
     * Drop the switched off mappings.
     *
     * @param MappingInterface[] $mappings
     * @return MappingInterface[]
     */
    private function onlyActive(array $mappings): array
    {
        $active = [];
        foreach ($mappings as $mapping) {
            if (!$mapping->getIsActive()) {
                continue;
            }

            $active[] = $mapping;
        }

        return $active;
    }
}
