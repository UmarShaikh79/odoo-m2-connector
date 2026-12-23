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

namespace MageTips\Odoo\Service\Export\Queue;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;

/**
 * The rules of the export queue: which order moves to which status.
 *
 * @since 1.0.0
 */
class OrderQueueService
{
    private const STALE_MINUTES = 10;
    private const PENDING_GRACE_MINUTES = 30;

    /** @var \MageTips\Odoo\Api\MessageLogRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /** @var \Magento\Framework\Api\SortOrderBuilder */
    private $sortOrderBuilder;

    /**
     * @param MessageLogRepositoryInterface $repository
     * @param SearchCriteriaBuilder $criteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     */
    public function __construct(
        MessageLogRepositoryInterface $repository,
        SearchCriteriaBuilder $criteriaBuilder,
        SortOrderBuilder $sortOrderBuilder
    ) {
        $this->repository = $repository;
        $this->criteriaBuilder = $criteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
    }

    /**
     * Add a new order.
     *
     * @param int $orderId
     * @param string $incrementId
     * @return bool False if already registered
     */
    public function register(int $orderId, string $incrementId): bool
    {
        return $this->repository->add($orderId, $incrementId);
    }

    /**
     * Take an order for processing.
     *
     * @param int $orderId
     * @return bool False if unknown, done, not due or taken
     */
    public function claim(int $orderId): bool
    {
        return $this->repository->claim($orderId, self::STALE_MINUTES);
    }

    /**
     * Remember that the order was cancelled in Magento.
     *
     * @param int $orderId
     * @return bool False if unknown or already requested
     */
    public function requestCancel(int $orderId): bool
    {
        return $this->repository->requestCancel($orderId);
    }

    /**
     * Get the orders that have to be published again.
     *
     * @param int $limit
     * @return MessageLogInterface[]
     */
    public function getDue(int $limit = 100): array
    {
        $due = array_merge(
            $this->findWaiting($limit),
            $this->findDueRetries($limit),
            $this->findAbandoned($limit)
        );

        return array_slice($due, 0, $limit);
    }

    /**
     * Remember that the order was published again, so it is not resent while it waits in the queue.
     *
     * @param int $orderId
     * @return void
     */
    public function markQueued(int $orderId): void
    {
        $this->repository->markQueued($orderId, self::STALE_MINUTES);
    }

    /**
     * Record a successful export.
     *
     * @param int $orderId
     * @param int $odooOrderId
     * @param int $attempts
     * @param string|null $warning
     * @return void
     */
    public function markSuccess(int $orderId, int $odooOrderId, int $attempts, ?string $warning = null): void
    {
        $this->repository->markSuccess($orderId, $odooOrderId, $attempts, $warning);
    }

    /**
     * Schedule another attempt.
     *
     * @param int $orderId
     * @param int $attempts
     * @param string $error
     * @param int $delaySeconds
     * @return void
     */
    public function markRetry(int $orderId, int $attempts, string $error, int $delaySeconds): void
    {
        $this->repository->updateByOrderId($orderId, [
            'status' => MessageLogInterface::RETRY,
            'attempts' => $attempts,
            'last_error' => $error,
            'next_attempt_at' => gmdate('Y-m-d H:i:s', time() + $delaySeconds),
        ]);
    }

    /**
     * Park the order for a person to look at.
     *
     * @param int $orderId
     * @param int $attempts
     * @param string $error
     * @return void
     */
    public function markDead(int $orderId, int $attempts, string $error): void
    {
        $this->repository->updateByOrderId($orderId, [
            'status' => MessageLogInterface::DEAD,
            'attempts' => $attempts,
            'last_error' => $error,
            'next_attempt_at' => null,
        ]);
    }

    /**
     * Record a successful cancellation.
     *
     * @param int $orderId
     * @param int $attempts
     * @return void
     */
    public function markCancelled(int $orderId, int $attempts): void
    {
        $this->repository->updateByOrderId($orderId, [
            'status' => MessageLogInterface::CANCELLED,
            'attempts' => $attempts,
            'last_error' => null,
            'next_attempt_at' => null,
        ]);
    }

    /**
     * Make a parked order pending again.
     *
     * @param int $orderId
     * @return void
     */
    public function resetForReplay(int $orderId): void
    {
        $this->repository->updateByOrderId($orderId, [
            'status' => MessageLogInterface::PENDING,
            'attempts' => 0,
            'next_attempt_at' => null,
        ]);
    }

    /**
     * Pending orders whose message apparently never arrived.
     *
     * @param int $limit
     * @return MessageLogInterface[]
     */
    private function findWaiting(int $limit): array
    {
        $this->criteriaBuilder->addFilter(MessageLogInterface::STATUS, MessageLogInterface::PENDING);
        $sentBefore = $this->minutesAgo(self::PENDING_GRACE_MINUTES);
        $this->criteriaBuilder->addFilter(MessageLogInterface::UPDATED_AT, $sentBefore, 'lt');

        return $this->search($limit);
    }

    /**
     * Retries whose time has come.
     *
     * @param int $limit
     * @return MessageLogInterface[]
     */
    private function findDueRetries(int $limit): array
    {
        $this->criteriaBuilder->addFilter(MessageLogInterface::STATUS, MessageLogInterface::RETRY);
        $this->criteriaBuilder->addFilter(MessageLogInterface::NEXT_ATTEMPT_AT, $this->minutesAgo(0), 'lteq');

        return $this->search($limit);
    }

    /**
     * Orders a consumer started and never finished.
     *
     * @param int $limit
     * @return MessageLogInterface[]
     */
    private function findAbandoned(int $limit): array
    {
        $this->criteriaBuilder->addFilter(MessageLogInterface::STATUS, MessageLogInterface::PROCESSING);
        $startedBefore = $this->minutesAgo(self::STALE_MINUTES);
        $this->criteriaBuilder->addFilter(MessageLogInterface::UPDATED_AT, $startedBefore, 'lt');

        return $this->search($limit);
    }

    /**
     * Run the prepared search, oldest order first.
     *
     * @param int $limit
     * @return MessageLogInterface[]
     */
    private function search(int $limit): array
    {
        $sort = $this->sortOrderBuilder->setField(MessageLogInterface::ENTITY_ID)
            ->setDirection(SortOrder::SORT_ASC)
            ->create();
        $criteria = $this->criteriaBuilder->addSortOrder($sort)->setPageSize($limit)->create();

        return $this->repository->getList($criteria)->getItems();
    }

    /**
     * Get a time in the past, in UTC like the database.
     *
     * @param int $minutes
     * @return string
     */
    private function minutesAgo(int $minutes): string
    {
        return gmdate('Y-m-d H:i:s', time() - $minutes * 60);
    }
}
