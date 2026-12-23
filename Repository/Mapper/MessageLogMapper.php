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
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\Data\MessageLogInterfaceFactory;
use MageTips\Odoo\Model\MessageLog;

/**
 * Turns a order log model into its data object.
 *
 * @since 1.0.0
 */
class MessageLogMapper
{
    /** @var \MageTips\Odoo\Api\Data\MessageLogInterfaceFactory */
    private $factory;

    /** @var \Magento\Framework\Api\DataObjectHelper */
    private $dataObjectHelper;

    /**
     * @param MessageLogInterfaceFactory $factory
     * @param DataObjectHelper $dataObjectHelper
     */
    public function __construct(
        MessageLogInterfaceFactory $factory,
        DataObjectHelper $dataObjectHelper
    ) {
        $this->factory = $factory;
        $this->dataObjectHelper = $dataObjectHelper;
    }

    /**
     * Map the model.
     *
     * @param MessageLog $model
     * @return MessageLogInterface
     */
    public function map(MessageLog $model): MessageLogInterface
    {
        $object = $this->factory->create();
        $this->dataObjectHelper->populateWithArray($object, $model->getData(), MessageLogInterface::class);

        return $object;
    }
}
