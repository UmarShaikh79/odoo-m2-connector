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

namespace MageTips\Odoo\Model;

use Magento\Framework\Model\AbstractModel;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Model\ResourceModel\MappingCollection;
use MageTips\Odoo\Model\ResourceModel\MappingResource;

/**
 * Field mapping model.
 *
 * @since 1.0.0
 */
class Mapping extends AbstractModel
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_eventPrefix = MappingInterface::TABLE_NAME;
        $this->_idFieldName = MappingInterface::ENTITY_ID;
        $this->_setResourceModel(MappingResource::class, MappingCollection::class);
    }
}
