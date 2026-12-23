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

namespace MageTips\Odoo\Repository\Service;

use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Model\ResourceModel\MappingCollectionFactory;
use MageTips\Odoo\Repository\Mapper\MappingMapper;

/**
 * Reads one field mapping.
 *
 * @since 1.0.0
 */
class GetMappingService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\MappingCollectionFactory */
    private $collectionFactory;

    /** @var \MageTips\Odoo\Repository\Mapper\MappingMapper */
    private $mapper;

    /**
     * @param MappingCollectionFactory $collectionFactory
     * @param MappingMapper $mapper
     */
    public function __construct(
        MappingCollectionFactory $collectionFactory,
        MappingMapper $mapper
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->mapper = $mapper;
    }

    /**
     * Read by ID.
     *
     * @param int $entityId
     * @return MappingInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): MappingInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('entity_id', $entityId);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Field mapping not found.'));
        }

        return $this->mapper->map($model);
    }
}
