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
use MageTips\Odoo\Api\Data\PayloadLogInterface;
use MageTips\Odoo\Api\PayloadLogRepositoryInterface;
use MageTips\Odoo\Repository\Service\DeletePayloadLogService;
use MageTips\Odoo\Repository\Service\GetListPayloadLogService;
use MageTips\Odoo\Repository\Service\GetPayloadLogService;
use MageTips\Odoo\Repository\Service\SavePayloadLogService;

/**
 * Saves, reads and deletes stored payloads.
 *
 * @since 1.0.0
 */
class PayloadLogRepository implements PayloadLogRepositoryInterface
{
    /** @var \MageTips\Odoo\Repository\Service\SavePayloadLogService */
    private $saveService;

    /** @var \MageTips\Odoo\Repository\Service\GetPayloadLogService */
    private $getService;

    /** @var \MageTips\Odoo\Repository\Service\GetListPayloadLogService */
    private $getListService;

    /** @var \MageTips\Odoo\Repository\Service\DeletePayloadLogService */
    private $deleteService;

    /**
     * @param SavePayloadLogService $saveService
     * @param GetPayloadLogService $getService
     * @param GetListPayloadLogService $getListService
     * @param DeletePayloadLogService $deleteService
     */
    public function __construct(
        SavePayloadLogService $saveService,
        GetPayloadLogService $getService,
        GetListPayloadLogService $getListService,
        DeletePayloadLogService $deleteService
    ) {
        $this->saveService = $saveService;
        $this->getService = $getService;
        $this->getListService = $getListService;
        $this->deleteService = $deleteService;
    }

    /**
     * @inheritdoc
     */
    public function save(PayloadLogInterface $record): PayloadLogInterface
    {
        return $this->saveService->save($record);
    }

    /**
     * @inheritdoc
     */
    public function getById(int $entityId): PayloadLogInterface
    {
        return $this->getService->getById($entityId);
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
    public function delete(PayloadLogInterface $record): bool
    {
        return $this->deleteService->delete($record);
    }

    /**
     * @inheritdoc
     */
    public function deleteOlderThan(int $days): int
    {
        return $this->deleteService->deleteOlderThan($days);
    }
}
