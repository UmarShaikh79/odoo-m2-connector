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

namespace MageTips\Odoo\Repository\Mapper;

use Magento\Framework\Api\DataObjectHelper;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\Data\MappingInterfaceFactory;
use MageTips\Odoo\Model\Mapping;

/**
 * Turns a field mapping model into its data object.
 *
 * @since 1.0.0
 */
class MappingMapper
{
    /** @var \MageTips\Odoo\Api\Data\MappingInterfaceFactory */
    private $factory;

    /** @var \Magento\Framework\Api\DataObjectHelper */
    private $dataObjectHelper;

    /**
     * @param MappingInterfaceFactory $factory
     * @param DataObjectHelper $dataObjectHelper
     */
    public function __construct(
        MappingInterfaceFactory $factory,
        DataObjectHelper $dataObjectHelper
    ) {
        $this->factory = $factory;
        $this->dataObjectHelper = $dataObjectHelper;
    }

    /**
     * Map the model.
     *
     * @param Mapping $model
     * @return MappingInterface
     */
    public function map(Mapping $model): MappingInterface
    {
        $object = $this->factory->create();
        $this->dataObjectHelper->populateWithArray($object, $model->getData(), MappingInterface::class);

        return $object;
    }
}
