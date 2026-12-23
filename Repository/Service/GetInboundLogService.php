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
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Model\ResourceModel\InboundLogCollectionFactory;
use MageTips\Odoo\Repository\Mapper\InboundLogMapper;

/**
 * Reads one import log.
 *
 * @since 1.0.0
 */
class GetInboundLogService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\InboundLogCollectionFactory */
    private $collectionFactory;

    /** @var \MageTips\Odoo\Repository\Mapper\InboundLogMapper */
    private $mapper;

    /**
     * @param InboundLogCollectionFactory $collectionFactory
     * @param InboundLogMapper $mapper
     */
    public function __construct(
        InboundLogCollectionFactory $collectionFactory,
        InboundLogMapper $mapper
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->mapper = $mapper;
    }

    /**
     * Read by ID.
     *
     * @param int $entityId
     * @return InboundLogInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): InboundLogInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('entity_id', $entityId);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Import log not found.'));
        }

        return $this->mapper->map($model);
    }

    /**
     * Read by kind and SKU or delivery number.
     *
     * @param string $kind
     * @param string $ref
     * @return InboundLogInterface
     * @throws NoSuchEntityException
     */
    public function getByReference(string $kind, string $ref): InboundLogInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('kind', $kind);
        $collection->addFieldToFilter('ref', $ref);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Import log not found.'));
        }

        return $this->mapper->map($model);
    }
}
