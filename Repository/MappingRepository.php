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
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Repository\Service\DeleteMappingService;
use MageTips\Odoo\Repository\Service\GetListMappingService;
use MageTips\Odoo\Repository\Service\GetMappingService;
use MageTips\Odoo\Repository\Service\SaveMappingService;

/**
 * Saves, reads and deletes field mappings.
 *
 * @since 1.0.0
 */
class MappingRepository implements MappingRepositoryInterface
{
    /** @var \MageTips\Odoo\Repository\Service\SaveMappingService */
    private $saveService;

    /** @var \MageTips\Odoo\Repository\Service\GetMappingService */
    private $getService;

    /** @var \MageTips\Odoo\Repository\Service\GetListMappingService */
    private $getListService;

    /** @var \MageTips\Odoo\Repository\Service\DeleteMappingService */
    private $deleteService;

    /**
     * @param SaveMappingService $saveService
     * @param GetMappingService $getService
     * @param GetListMappingService $getListService
     * @param DeleteMappingService $deleteService
     */
    public function __construct(
        SaveMappingService $saveService,
        GetMappingService $getService,
        GetListMappingService $getListService,
        DeleteMappingService $deleteService
    ) {
        $this->saveService = $saveService;
        $this->getService = $getService;
        $this->getListService = $getListService;
        $this->deleteService = $deleteService;
    }

    /**
     * @inheritdoc
     */
    public function save(MappingInterface $record): MappingInterface
    {
        return $this->saveService->save($record);
    }

    /**
     * @inheritdoc
     */
    public function getById(int $entityId): MappingInterface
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
    public function delete(MappingInterface $record): bool
    {
        return $this->deleteService->delete($record);
    }
}
