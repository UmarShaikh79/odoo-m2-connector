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
use MageTips\Odoo\Api\Data\ProductQueueInterface;
use MageTips\Odoo\Api\Data\ProductQueueInterfaceFactory;

/**
 * Turns a database row into a queued product.
 *
 * @since 1.0.0
 */
class ProductQueueMapper
{
    /** @var \MageTips\Odoo\Api\Data\ProductQueueInterfaceFactory */
    private $factory;

    /** @var \Magento\Framework\Api\DataObjectHelper */
    private $dataObjectHelper;

    /**
     * @param ProductQueueInterfaceFactory $factory
     * @param DataObjectHelper $dataObjectHelper
     */
    public function __construct(
        ProductQueueInterfaceFactory $factory,
        DataObjectHelper $dataObjectHelper
    ) {
        $this->factory = $factory;
        $this->dataObjectHelper = $dataObjectHelper;
    }

    /**
     * Map one row.
     *
     * @param array $row
     * @return ProductQueueInterface
     */
    public function map(array $row): ProductQueueInterface
    {
        $object = $this->factory->create();
        $this->dataObjectHelper->populateWithArray($object, $row, ProductQueueInterface::class);

        return $object;
    }
}
