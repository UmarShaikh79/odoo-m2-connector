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
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Model\InboundLogFactory;
use MageTips\Odoo\Model\ResourceModel\InboundLogResource;

/**
 * Deletes a import log.
 *
 * @since 1.0.0
 */
class DeleteInboundLogService
{
    /** @var \MageTips\Odoo\Model\InboundLogFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\InboundLogResource */
    private $resource;

    /**
     * @param InboundLogFactory $factory
     * @param InboundLogResource $resource
     */
    public function __construct(
        InboundLogFactory $factory,
        InboundLogResource $resource
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
    }

    /**
     * Delete the record.
     *
     * @param InboundLogInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(InboundLogInterface $record): bool
    {
        try {
            $model = $this->factory->create();
            $this->resource->load($model, $record->getEntityId());
            $this->resource->delete($model);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the import log: %1', $e->getMessage()), $e);
        }

        return true;
    }
}
