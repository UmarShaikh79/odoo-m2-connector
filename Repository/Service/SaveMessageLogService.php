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
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Model\MessageLogFactory;
use MageTips\Odoo\Model\ResourceModel\MessageLogResource;
use MageTips\Odoo\Repository\Mapper\MessageLogMapper;

/**
 * Saves a order log.
 *
 * @since 1.0.0
 */
class SaveMessageLogService
{
    /** @var \MageTips\Odoo\Model\MessageLogFactory */
    private $factory;

    /** @var \MageTips\Odoo\Model\ResourceModel\MessageLogResource */
    private $resource;

    /** @var \MageTips\Odoo\Repository\Mapper\MessageLogMapper */
    private $mapper;

    /**
     * @param MessageLogFactory $factory
     * @param MessageLogResource $resource
     * @param MessageLogMapper $mapper
     */
    public function __construct(
        MessageLogFactory $factory,
        MessageLogResource $resource,
        MessageLogMapper $mapper
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Save the record.
     *
     * @param MessageLogInterface $record
     * @return MessageLogInterface
     * @throws CouldNotSaveException
     */
    public function save(MessageLogInterface $record): MessageLogInterface
    {
        $model = $this->factory->create()->setData($record->toArray());
        try {
            $this->resource->save($model);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the order log: %1', $e->getMessage()), $e);
        }

        return $this->mapper->map($model);
    }
}
