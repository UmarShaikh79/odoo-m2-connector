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

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use MageTips\Odoo\Model\ResourceModel\MessageLogCollectionFactory;
use MageTips\Odoo\Repository\Mapper\MessageLogMapper;

/**
 * Searches order log records.
 *
 * @since 1.0.0
 */
class GetListMessageLogService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\MessageLogCollectionFactory */
    private $collectionFactory;

    /** @var \Magento\Framework\Api\SearchResultsInterfaceFactory */
    private $searchResultsFactory;

    /** @var \Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface */
    private $collectionProcessor;

    /** @var \MageTips\Odoo\Repository\Mapper\MessageLogMapper */
    private $mapper;

    /**
     * @param MessageLogCollectionFactory $collectionFactory
     * @param SearchResultsInterfaceFactory $searchResultsFactory
     * @param CollectionProcessorInterface $collectionProcessor
     * @param MessageLogMapper $mapper
     */
    public function __construct(
        MessageLogCollectionFactory $collectionFactory,
        SearchResultsInterfaceFactory $searchResultsFactory,
        CollectionProcessorInterface $collectionProcessor,
        MessageLogMapper $mapper
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->collectionProcessor = $collectionProcessor;
        $this->mapper = $mapper;
    }

    /**
     * Get the matching records.
     *
     * @param SearchCriteriaInterface $criteria
     * @return SearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $criteria): SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($criteria, $collection);
        $items = [];
        foreach ($collection as $model) {
            $items[] = $this->mapper->map($model);
        }

        $results = $this->searchResultsFactory->create();
        $results->setSearchCriteria($criteria);
        $results->setItems($items);
        $results->setTotalCount($collection->getSize());

        return $results;
    }
}
