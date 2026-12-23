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

namespace MageTips\Odoo\Service\Mapping;

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\CsvContentMapper;

/**
 * A filled example file to edit. Its lines are switched off, so importing it unchanged sends nothing.
 *
 * @since 1.0.0
 */
class SampleCsvService
{
    /** Cells in the order of CsvRowMapper::COLUMNS. */
    private const ORDER_LINES = [
        ['origin', 'order_column', 'increment_id', 'text', '', '', '0', 'create', '0'],
        ['note', 'order_column', 'customer_note', 'text', '', 'No comment', '0', 'create', '0'],
    ];

    private const CUSTOMER_LINES = [
        ['vat', 'attribute', 'taxvat', 'text', '', '', '0', 'create', '0'],
        ['comment', 'static', '', 'text', '', 'Created by Magento', '0', 'create', '0'],
        ['ref', 'attribute', 'group_id', 'text', "1=RETAIL\n2=WHOLESALE", '', '0', 'create', '0'],
    ];

    private const BILLING_LINES = [
        ['email', 'address_column', 'email', 'text', '', '', '0', 'create', '0'],
        ['comment', 'static', '', 'text', '', 'Billing address from Magento', '0', 'create', '0'],
    ];

    private const SHIPPING_LINES = [
        ['email', 'address_column', 'email', 'text', '', '', '0', 'create', '0'],
        ['comment', 'address_column', 'company', 'text', '', 'Private address', '0', 'create', '0'],
    ];

    private const ORDER_LINE_LINES = [
        ['customer_lead', 'static', '', 'decimal', '', '2', '0', 'create', '0'],
    ];

    private const PRODUCT_LINES = [
        ['description_sale', 'product', 'short_description', 'text', '', '', '0', 'both', '0'],
        ['barcode', 'product', 'sku', 'text', '', '', '0', 'create', '0'],
    ];

    private const SAMPLES = [
        MappingInterface::ORDER => self::ORDER_LINES,
        MappingInterface::CUSTOMER => self::CUSTOMER_LINES,
        MappingInterface::BILLING_ADDRESS => self::BILLING_LINES,
        MappingInterface::SHIPPING_ADDRESS => self::SHIPPING_LINES,
        MappingInterface::ORDER_LINE => self::ORDER_LINE_LINES,
        MappingInterface::PRODUCT => self::PRODUCT_LINES,
    ];

    /** @var \MageTips\Odoo\Mapper\Mapping\CsvContentMapper */
    private $contentMapper;

    /**
     * @param CsvContentMapper $contentMapper
     */
    public function __construct(
        CsvContentMapper $contentMapper
    ) {
        $this->contentMapper = $contentMapper;
    }

    /**
     * Get the sample of one entity.
     *
     * @param string $entityType
     * @return string
     */
    public function execute(string $entityType): string
    {
        return $this->contentMapper->map(self::SAMPLES[$entityType] ?? self::ORDER_LINES);
    }
}
