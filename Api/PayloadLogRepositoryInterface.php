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
use MageTips\Odoo\Api\Data\PayloadLogInterface;

/**
 * Payload log repository.
 *
 * @since 1.0.0
 */
interface PayloadLogRepositoryInterface
{
    /**
     * Save a record.
     *
     * @param PayloadLogInterface $record
     * @return PayloadLogInterface
     * @throws CouldNotSaveException
     */
    public function save(PayloadLogInterface $record): PayloadLogInterface;

    /**
     * Read one record.
     *
     * @param int $entityId
     * @return PayloadLogInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): PayloadLogInterface;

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
     * @param PayloadLogInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(PayloadLogInterface $record): bool;

    /**
     * Delete everything older than the given number of days.
     *
     * @param int $days
     * @return int Deleted rows
     */
    public function deleteOlderThan(int $days): int;
}
