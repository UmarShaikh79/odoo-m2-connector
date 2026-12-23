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
use MageTips\Odoo\Api\Data\MessageLogInterface;

/**
 * Order log repository.
 *
 * @since 1.0.0
 */
interface MessageLogRepositoryInterface
{
    /**
     * Save a record.
     *
     * @param MessageLogInterface $record
     * @return MessageLogInterface
     * @throws CouldNotSaveException
     */
    public function save(MessageLogInterface $record): MessageLogInterface;

    /**
     * Read one record.
     *
     * @param int $entityId
     * @return MessageLogInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): MessageLogInterface;

    /**
     * Read one record.
     *
     * @param int $orderId
     * @return MessageLogInterface
     * @throws NoSuchEntityException
     */
    public function getByOrderId(int $orderId): MessageLogInterface;

    /**
     * Read one record.
     *
     * @param string $incrementId
     * @return MessageLogInterface
     * @throws NoSuchEntityException
     */
    public function getByIncrementId(string $incrementId): MessageLogInterface;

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
     * @param MessageLogInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(MessageLogInterface $record): bool;

    /**
     * Add a new pending order, unless it is already there.
     *
     * @param int $orderId
     * @param string $incrementId
     * @return bool False if already there
     */
    public function add(int $orderId, string $incrementId): bool;

    /**
     * Take an order for processing.
     *
     * @param int $orderId
     * @param int $staleMinutes
     * @return bool False if unknown, done, not due or taken
     */
    public function claim(int $orderId, int $staleMinutes): bool;

    /**
     * Remember that the order was cancelled in Magento.
     *
     * @param int $orderId
     * @return bool False if unknown or already requested
     */
    public function requestCancel(int $orderId): bool;

    /**
     * Record a successful export.
     *
     * @param int $orderId
     * @param int $odooOrderId
     * @param int $attempts
     * @param string|null $warning
     * @return void
     */
    public function markSuccess(int $orderId, int $odooOrderId, int $attempts, ?string $warning): void;

    /**
     * Change only the given columns, so that nothing written meanwhile is overwritten.
     *
     * @param int $orderId
     * @param array $values
     * @return void
     */
    public function updateByOrderId(int $orderId, array $values): void;

    /**
     * Restart the waiting time of an order that was just published again.
     *
     * @param int $orderId
     * @param int $staleMinutes
     * @return void
     */
    public function markQueued(int $orderId, int $staleMinutes): void;
}
