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
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Model\ResourceModel\MessageLogCollectionFactory;
use MageTips\Odoo\Repository\Mapper\MessageLogMapper;

/**
 * Reads one order log.
 *
 * @since 1.0.0
 */
class GetMessageLogService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\MessageLogCollectionFactory */
    private $collectionFactory;

    /** @var \MageTips\Odoo\Repository\Mapper\MessageLogMapper */
    private $mapper;

    /**
     * @param MessageLogCollectionFactory $collectionFactory
     * @param MessageLogMapper $mapper
     */
    public function __construct(
        MessageLogCollectionFactory $collectionFactory,
        MessageLogMapper $mapper
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->mapper = $mapper;
    }

    /**
     * Read by ID.
     *
     * @param int $entityId
     * @return MessageLogInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $entityId): MessageLogInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('entity_id', $entityId);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Order log not found.'));
        }

        return $this->mapper->map($model);
    }

    /**
     * Read by Magento order ID.
     *
     * @param int $orderId
     * @return MessageLogInterface
     * @throws NoSuchEntityException
     */
    public function getByOrderId(int $orderId): MessageLogInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('order_id', $orderId);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Order log not found.'));
        }

        return $this->mapper->map($model);
    }

    /**
     * Read by order number.
     *
     * @param string $incrementId
     * @return MessageLogInterface
     * @throws NoSuchEntityException
     */
    public function getByIncrementId(string $incrementId): MessageLogInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('increment_id', $incrementId);
        $model = $collection->getFirstItem();
        if (!$model->getId()) {
            throw new NoSuchEntityException(__('Order log not found.'));
        }

        return $this->mapper->map($model);
    }
}
