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

use Magento\Framework\Exception\CouldNotSaveException;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Model\InboundLogFactory;
use MageTips\Odoo\Model\ResourceModel\InboundLogResource;
use MageTips\Odoo\Repository\Mapper\InboundLogMapper;

/**
 * Saves a import log.
 *
 * @since 1.0.0
 */
class SaveInboundLogService
{
    /** @var \MageTips\Odoo\Model\InboundLogFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\InboundLogResource */
    private $resource;

    /** @var \MageTips\Odoo\Repository\Mapper\InboundLogMapper */
    private $mapper;

    /**
     * @param InboundLogFactory $factory
     * @param InboundLogResource $resource
     * @param InboundLogMapper $mapper
     */
    public function __construct(
        InboundLogFactory $factory,
        InboundLogResource $resource,
        InboundLogMapper $mapper
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Save the record.
     *
     * @param InboundLogInterface $record
     * @return InboundLogInterface
     * @throws CouldNotSaveException
     */
    public function save(InboundLogInterface $record): InboundLogInterface
    {
        $model = $this->factory->create()->setData($record->toArray());
        try {
            $this->resource->save($model);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the import log: %1', $e->getMessage()), $e);
        }

        return $this->mapper->map($model);
    }
}
