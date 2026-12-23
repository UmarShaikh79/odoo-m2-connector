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
use MageTips\Odoo\Api\Data\InboundLogInterface;

/**
 * Import log repository.
 *
 * @since 1.0.0
 */
interface InboundLogRepositoryInterface
{
    /**
     * Save a record.
     *
     * @param InboundLogInterface $record
     * @return InboundLogInterface
     * @throws CouldNotSaveException
     */
    public function save(InboundLogInterface $record): InboundLogInterface;

    /**
     * Read one record.
     *
     * @param int $entityId
     * @return InboundLogInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): InboundLogInterface;

    /**
     * Read one record.
     *
     * @param string $kind
     * @param string $ref
     * @return InboundLogInterface
     * @throws NoSuchEntityException
     */
    public function getByReference(string $kind, string $ref): InboundLogInterface;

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
     * @param InboundLogInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(InboundLogInterface $record): bool;
}
