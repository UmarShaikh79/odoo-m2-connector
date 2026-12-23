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
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\Data\InboundLogInterfaceFactory;
use MageTips\Odoo\Model\InboundLog;

/**
 * Turns a import log model into its data object.
 *
 * @since 1.0.0
 */
class InboundLogMapper
{
    /** @var \MageTips\Odoo\Api\Data\InboundLogInterfaceFactory */
    private $factory;

    /** @var \Magento\Framework\Api\DataObjectHelper */
    private $dataObjectHelper;

    /**
     * @param InboundLogInterfaceFactory $factory
     * @param DataObjectHelper $dataObjectHelper
     */
    public function __construct(
        InboundLogInterfaceFactory $factory,
        DataObjectHelper $dataObjectHelper
    ) {
        $this->factory = $factory;
        $this->dataObjectHelper = $dataObjectHelper;
    }

    /**
     * Map the model.
     *
     * @param InboundLog $model
     * @return InboundLogInterface
     */
    public function map(InboundLog $model): InboundLogInterface
    {
        $object = $this->factory->create();
        $this->dataObjectHelper->populateWithArray($object, $model->getData(), InboundLogInterface::class);

        return $object;
    }
}
