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
use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Api\Data\AdjustmentInterfaceFactory;

/**
 * Turns a database row into a queued refund or partial cancellation.
 *
 * @since 1.0.0
 */
class AdjustmentMapper
{
    /** @var \MageTips\Odoo\Api\Data\AdjustmentInterfaceFactory */
    private $factory;

    /** @var \Magento\Framework\Api\DataObjectHelper */
    private $dataObjectHelper;

    /**
     * @param AdjustmentInterfaceFactory $factory
     * @param DataObjectHelper $dataObjectHelper
     */
    public function __construct(
        AdjustmentInterfaceFactory $factory,
        DataObjectHelper $dataObjectHelper
    ) {
        $this->factory = $factory;
        $this->dataObjectHelper = $dataObjectHelper;
    }

    /**
     * Map one row.
     *
     * @param array $row
     * @return AdjustmentInterface
     */
    public function map(array $row): AdjustmentInterface
    {
        $object = $this->factory->create();
        $this->dataObjectHelper->populateWithArray($object, $row, AdjustmentInterface::class);

        return $object;
    }
}
