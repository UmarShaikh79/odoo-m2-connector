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

namespace MageTips\Odoo\Repository;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Repository\Service\ChangeMessageLogService;
use MageTips\Odoo\Repository\Service\DeleteMessageLogService;
use MageTips\Odoo\Repository\Service\GetListMessageLogService;
use MageTips\Odoo\Repository\Service\GetMessageLogService;
use MageTips\Odoo\Repository\Service\SaveMessageLogService;

/**
 * Order log repository.
 *
 * @since 1.0.0
 */
class MessageLogRepository implements MessageLogRepositoryInterface
{
    /** @var \MageTips\Odoo\Repository\Service\SaveMessageLogService */
    private $saveService;

    /** @var \MageTips\Odoo\Repository\Service\GetMessageLogService */
    private $getService;

    /** @var \MageTips\Odoo\Repository\Service\GetListMessageLogService */
    private $getListService;

    /** @var \MageTips\Odoo\Repository\Service\DeleteMessageLogService */
    private $deleteService;

    /** @var \MageTips\Odoo\Repository\Service\ChangeMessageLogService */
    private $changeMessageLogService;

    /**
     * @param SaveMessageLogService $saveService
     * @param GetMessageLogService $getService
     * @param GetListMessageLogService $getListService
     * @param DeleteMessageLogService $deleteService
     * @param ChangeMessageLogService $changeMessageLogService
     */
    public function __construct(
        SaveMessageLogService $saveService,
        GetMessageLogService $getService,
        GetListMessageLogService $getListService,
        DeleteMessageLogService $deleteService,
        ChangeMessageLogService $changeMessageLogService
    ) {
        $this->saveService = $saveService;
        $this->getService = $getService;
        $this->getListService = $getListService;
        $this->deleteService = $deleteService;
        $this->changeMessageLogService = $changeMessageLogService;
    }

    /**
     * @inheritdoc
     */
    public function save(MessageLogInterface $record): MessageLogInterface
    {
        return $this->saveService->save($record);
    }

    /**
     * @inheritdoc
     */
    public function getById(int $entityId): MessageLogInterface
    {
        return $this->getService->getById($entityId);
    }

    /**
     * @inheritdoc
     */
    public function getByOrderId(int $orderId): MessageLogInterface
    {
        return $this->getService->getByOrderId($orderId);
    }

    /**
     * @inheritdoc
     */
    public function getByIncrementId(string $incrementId): MessageLogInterface
    {
        return $this->getService->getByIncrementId($incrementId);
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $criteria): SearchResultsInterface
    {
        return $this->getListService->getList($criteria);
    }

    /**
     * @inheritdoc
     */
    public function delete(MessageLogInterface $record): bool
    {
        return $this->deleteService->delete($record);
    }

    /**
     * @inheritdoc
     */
    public function add(int $orderId, string $incrementId): bool
    {
        return $this->changeMessageLogService->add($orderId, $incrementId);
    }

    /**
     * @inheritdoc
     */
    public function claim(int $orderId, int $staleMinutes): bool
    {
        return $this->changeMessageLogService->claim($orderId, $staleMinutes);
    }

    /**
     * @inheritdoc
     */
    public function requestCancel(int $orderId): bool
    {
        return $this->changeMessageLogService->requestCancel($orderId);
    }

    /**
     * @inheritdoc
     */
    public function markSuccess(int $orderId, int $odooOrderId, int $attempts, ?string $warning): void
    {
        $this->changeMessageLogService->markSuccess($orderId, $odooOrderId, $attempts, $warning);
    }

    /**
     * @inheritdoc
     */
    public function updateByOrderId(int $orderId, array $values): void
    {
        $this->changeMessageLogService->updateByOrderId($orderId, $values);
    }

    /**
     * @inheritdoc
     */
    public function markQueued(int $orderId, int $staleMinutes): void
    {
        $this->changeMessageLogService->markQueued($orderId, $staleMinutes);
    }
}
