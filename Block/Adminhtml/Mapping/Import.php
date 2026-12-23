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

namespace MageTips\Odoo\Block\Adminhtml\Mapping;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\CsvRowMapper;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;

/**
 * Data of the CSV upload form.
 *
 * @since 1.0.0
 */
class Import extends Template
{
    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param EntityMapper $entityMapper
     * @param array $data
     */
    public function __construct(
        Context $context,
        EntityMapper $entityMapper,
        array $data = []
    ) {
        $this->entityMapper = $entityMapper;
        parent::__construct($context, $data);
    }

    /**
     * Get the upload address, with the entity and store level kept.
     *
     * @return string
     */
    public function getPostUrl(): string
    {
        return $this->getUrl('*/*/importPost', ['_current' => true]);
    }

    /**
     * Get the address of the grid.
     *
     * @return string
     */
    public function getBackUrl(): string
    {
        $entity = $this->entityMapper->map((string)$this->getRequest()->getParam('entity'));
        $list = MappingInterface::LIST_ACTIONS[$entity];

        return $this->getUrl('*/*/' . $list, ['_current' => true, 'entity' => null]);
    }

    /**
     * Get the address of the sample file.
     *
     * @return string
     */
    public function getSampleUrl(): string
    {
        return $this->getUrl('*/*/sample', ['_current' => true]);
    }

    /**
     * Get the columns a file must have.
     *
     * @return string
     */
    public function getColumns(): string
    {
        return implode(', ', CsvRowMapper::COLUMNS);
    }
}
