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

namespace MageTips\Odoo\Ui\DataProvider;

use Magento\Framework\Api\Filter;
use Magento\Framework\App\RequestInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use MageTips\Odoo\Mapper\Mapping\ScopeMapper;
use MageTips\Odoo\Service\Mapping\FilterGridRowsService;
use MageTips\Odoo\Service\Mapping\GetGridRowsService;

/**
 * Rows of a mapping grid, for the store level in the page address.
 *
 * @since 1.0.0
 */
class MappingDataProvider extends AbstractDataProvider
{
    /** @var \MageTips\Odoo\Service\Mapping\GetGridRowsService */
    private $getRows;

    /** @var \MageTips\Odoo\Service\Mapping\FilterGridRowsService */
    private $filterRows;

    /** @var \MageTips\Odoo\Mapper\Mapping\ScopeMapper */
    private $scopeMapper;

    /** @var \Magento\Framework\App\RequestInterface */
    private $request;

    /** @var string */
    private $entityType;

    /** @var Filter[] */
    private $filters = [];

    /** @var array */
    private $order = [];

    /** @var int */
    private $page = 1;

    /** @var int */
    private $pageSize = 20;

    /**
     * @param GetGridRowsService $getRows
     * @param FilterGridRowsService $filterRows
     * @param ScopeMapper $scopeMapper
     * @param RequestInterface $request
     * @param string $entityType
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        GetGridRowsService $getRows,
        FilterGridRowsService $filterRows,
        ScopeMapper $scopeMapper,
        RequestInterface $request,
        string $entityType,
        $name,
        $primaryFieldName,
        $requestFieldName,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->getRows = $getRows;
        $this->filterRows = $filterRows;
        $this->scopeMapper = $scopeMapper;
        $this->request = $request;
        $this->entityType = $entityType;
        $this->keepLevelInUpdateUrl();
    }

    /**
     * @inheritdoc
     */
    public function addFilter(Filter $filter)
    {
        $this->filters[] = $filter;
    }

    /**
     * @inheritdoc
     */
    public function addOrder($field, $direction)
    {
        $this->order = [$field, $direction];
    }

    /**
     * @inheritdoc
     */
    public function setLimit($offset, $size)
    {
        $this->page = (int)$offset;
        $this->pageSize = (int)$size;
    }

    /**
     * @inheritdoc
     */
    public function getData()
    {
        $scope = $this->scopeMapper->map($this->request);
        $rows = $this->getRows->execute($this->entityType, $scope);
        $rows = $this->filterRows->filter($rows, $this->filters);
        if ($this->order) {
            $rows = $this->filterRows->sort($rows, $this->order[0], $this->order[1]);
        }

        $offset = max(0, $this->page - 1) * $this->pageSize;

        return ['totalRecords' => count($rows), 'items' => array_slice($rows, $offset, $this->pageSize)];
    }

    /**
     * Without this, reloading the grid would fall back to the default level.
     *
     * @return void
     */
    private function keepLevelInUpdateUrl(): void
    {
        foreach (['store', 'website'] as $param) {
            $value = (int)$this->request->getParam($param);
            if (!$value) {
                continue;
            }

            if (!isset($this->data['config']['update_url'])) {
                continue;
            }

            $this->data['config']['update_url'] .= $param . '/' . $value . '/';
        }
    }
}
