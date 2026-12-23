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
use MageTips\Odoo\Api\Data\PayloadLogInterface;
use MageTips\Odoo\Model\PayloadLogFactory;
use MageTips\Odoo\Model\ResourceModel\PayloadLogResource;

/**
 * Deletes a payload log.
 *
 * @since 1.0.0
 */
class DeletePayloadLogService
{
    /** @var \MageTips\Odoo\Model\PayloadLogFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\PayloadLogResource */
    private $resource;

    /**
     * @param PayloadLogFactory $factory
     * @param PayloadLogResource $resource
     */
    public function __construct(
        PayloadLogFactory $factory,
        PayloadLogResource $resource
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
    }

    /**
     * Delete the record.
     *
     * @param PayloadLogInterface $record
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(PayloadLogInterface $record): bool
    {
        try {
            $model = $this->factory->create();
            $this->resource->load($model, $record->getEntityId());
            $this->resource->delete($model);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the payload log: %1', $e->getMessage()), $e);
        }

        return true;
    }

    /**
     * Delete old records in batches, without loading them.
     *
     * @param int $days
     * @return int Deleted rows
     * @throws CouldNotDeleteException
     */
    public function deleteOlderThan(int $days): int
    {
        try {
            return $this->resource->deleteOlderThan($days);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the payload log: %1', $e->getMessage()), $e);
        }
    }
}
