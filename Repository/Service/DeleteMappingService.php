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

use Magento\Framework\Exception\CouldNotDeleteException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Model\MappingFactory;
use MageTips\Odoo\Model\ResourceModel\MappingResource;

/**
 * Deletes a field mapping.
 *
 * @since 1.0.0
 */
class DeleteMappingService
{
    /** @var \MageTips\Odoo\Model\MappingFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\MappingResource */
    private $resource;

    /**
     * @param MappingFactory $factory
     * @param MappingResource $resource
     */
    public function __construct(
        MappingFactory $factory,
        MappingResource $resource
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
    }

    /**
     * Delete the record.
     *
     * @param MappingInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(MappingInterface $record): bool
    {
        try {
            $model = $this->factory->create();
            $this->resource->load($model, $record->getEntityId());
            $this->resource->delete($model);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the field mapping: %1', $e->getMessage()), $e);
        }

        return true;
    }
}
