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
use MageTips\Odoo\Api\Data\PayloadLogInterface;
use MageTips\Odoo\Model\ResourceModel\PayloadLogCollectionFactory;
use MageTips\Odoo\Repository\Mapper\PayloadLogMapper;

/**
 * Reads one payload log.
 *
 * @since 1.0.0
 */
class GetPayloadLogService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\PayloadLogCollectionFactory */
    private $collectionFactory;

    /** @var \MageTips\Odoo\Repository\Mapper\PayloadLogMapper */
    private $mapper;

    /**
     * @param PayloadLogCollectionFactory $collectionFactory
     * @param PayloadLogMapper $mapper
     */
    public function __construct(
        PayloadLogCollectionFactory $collectionFactory,
        PayloadLogMapper $mapper
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->mapper = $mapper;
    }

    /**
     * Read by ID.
     *
     * @param int $entityId
     * @return PayloadLogInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): PayloadLogInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('entity_id', $entityId);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Payload log not found.'));
        }

        return $this->mapper->map($model);
    }
}
