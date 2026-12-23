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

namespace MageTips\Odoo\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * Field mapping repository.
 *
 * @since 1.0.0
 */
interface MappingRepositoryInterface
{
    /**
     * Save a record.
     *
     * @param MappingInterface $record
     * @return MappingInterface
     * @throws CouldNotSaveException
     */
    public function save(MappingInterface $record): MappingInterface;

    /**
     * Read one record.
     *
     * @param int $entityId
     * @return MappingInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): MappingInterface;

    /**
     * Search records.
     *
     * @param SearchCriteriaInterface $criteria
     * @return SearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $criteria): SearchResultsInterface;

    /**
     * Delete a record.
     *
     * @param MappingInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(MappingInterface $record): bool;
}
