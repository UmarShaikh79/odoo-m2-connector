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
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Model\MappingFactory;
use MageTips\Odoo\Model\ResourceModel\MappingResource;
use MageTips\Odoo\Repository\Mapper\MappingMapper;

/**
 * Saves a field mapping.
 *
 * @since 1.0.0
 */
class SaveMappingService
{
    /** @var \MageTips\Odoo\Model\MappingFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\MappingResource */
    private $resource;

    /** @var \MageTips\Odoo\Repository\Mapper\MappingMapper */
    private $mapper;

    /**
     * @param MappingFactory $factory
     * @param MappingResource $resource
     * @param MappingMapper $mapper
     */
    public function __construct(
        MappingFactory $factory,
        MappingResource $resource,
        MappingMapper $mapper
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Save the record.
     *
     * @param MappingInterface $record
     * @return MappingInterface
     * @throws CouldNotSaveException
     */
    public function save(MappingInterface $record): MappingInterface
    {
        $model = $this->factory->create()->setData($record->toArray());
        try {
            $this->resource->save($model);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the field mapping: %1', $e->getMessage()), $e);
        }

        return $this->mapper->map($model);
    }
}
