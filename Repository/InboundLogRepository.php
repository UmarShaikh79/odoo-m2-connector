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
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Repository\Service\DeleteInboundLogService;
use MageTips\Odoo\Repository\Service\GetInboundLogService;
use MageTips\Odoo\Repository\Service\GetListInboundLogService;
use MageTips\Odoo\Repository\Service\SaveInboundLogService;

/**
 * Import log repository.
 *
 * @since 1.0.0
 */
class InboundLogRepository implements InboundLogRepositoryInterface
{
    /** @var \MageTips\Odoo\Repository\Service\SaveInboundLogService */
    private $saveService;

    /** @var \MageTips\Odoo\Repository\Service\GetInboundLogService */
    private $getService;

    /** @var \MageTips\Odoo\Repository\Service\GetListInboundLogService */
    private $getListService;

    /** @var \MageTips\Odoo\Repository\Service\DeleteInboundLogService */
    private $deleteService;

    /**
     * @param SaveInboundLogService $saveService
     * @param GetInboundLogService $getService
     * @param GetListInboundLogService $getListService
     * @param DeleteInboundLogService $deleteService
     */
    public function __construct(
        SaveInboundLogService $saveService,
        GetInboundLogService $getService,
        GetListInboundLogService $getListService,
        DeleteInboundLogService $deleteService
    ) {
        $this->saveService = $saveService;
        $this->getService = $getService;
        $this->getListService = $getListService;
        $this->deleteService = $deleteService;
    }

    /**
     * @inheritdoc
     */
    public function save(InboundLogInterface $record): InboundLogInterface
    {
        return $this->saveService->save($record);
    }

    /**
     * @inheritdoc
     */
    public function getById(int $entityId): InboundLogInterface
    {
        return $this->getService->getById($entityId);
    }

    /**
     * @inheritdoc
     */
    public function getByReference(string $kind, string $ref): InboundLogInterface
    {
        return $this->getService->getByReference($kind, $ref);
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
    public function delete(InboundLogInterface $record): bool
    {
        return $this->deleteService->delete($record);
    }
}
