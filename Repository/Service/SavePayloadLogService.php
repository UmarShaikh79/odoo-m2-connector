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
use MageTips\Odoo\Api\Data\PayloadLogInterface;
use MageTips\Odoo\Model\PayloadLogFactory;
use MageTips\Odoo\Model\ResourceModel\PayloadLogResource;
use MageTips\Odoo\Repository\Mapper\PayloadLogMapper;

/**
 * Saves a payload log.
 *
 * @since 1.0.0
 */
class SavePayloadLogService
{
    /** @var \MageTips\Odoo\Model\PayloadLogFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\PayloadLogResource */
    private $resource;

    /** @var \MageTips\Odoo\Repository\Mapper\PayloadLogMapper */
    private $mapper;

    /**
     * @param PayloadLogFactory $factory
     * @param PayloadLogResource $resource
     * @param PayloadLogMapper $mapper
     */
    public function __construct(
        PayloadLogFactory $factory,
        PayloadLogResource $resource,
        PayloadLogMapper $mapper
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Save the record.
     *
     * @param PayloadLogInterface $record
     * @return PayloadLogInterface
     * @throws CouldNotSaveException
     */
    public function save(PayloadLogInterface $record): PayloadLogInterface
    {
        $model = $this->factory->create()->setData($record->toArray());
        try {
            $this->resource->save($model);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the payload log: %1', $e->getMessage()), $e);
        }

        return $this->mapper->map($model);
    }
}
