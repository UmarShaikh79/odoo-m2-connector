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

namespace MageTips\Odoo\Mapper\Mapping;

use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * Grid rows for the Odoo fields the connector fills itself.
 *
 * @since 1.0.0
 */
class LockedRowMapper
{
    /**
     * Protected from mappings, but not listed: the connector never sets them on the customer contact itself.
     */
    private const UNLISTED_FIELDS = [
        MappingInterface::CUSTOMER => ['parent_id', 'type'],
    ];

    /**
     * Get the rows of one entity.
     *
     * @param string $entityType
     * @return array[]
     */
    public function map(string $entityType): array
    {
        $unlisted = self::UNLISTED_FIELDS[$entityType] ?? [];
        $listed = array_diff(MappingInterface::CORE_FIELDS[$entityType], $unlisted);

        $rows = [];
        foreach ($listed as $field) {
            $rows[] = $this->getRow($entityType, $field);
        }

        return $rows;
    }

    /**
     * Describe one locked field.
     *
     * @param string $entityType
     * @param string $field
     * @return array
     */
    private function getRow(string $entityType, string $field): array
    {
        [$source, $sendAs] = $this->describe($entityType)[$field];

        return [
            'row_id' => 'locked_' . $field,
            'entity_id' => null,
            'entity_type' => $entityType,
            'odoo_field' => $field,
            'magento_source' => $source,
            'source_type' => 'connector',
            'conversion' => $sendAs,
            'default_value' => '',
            'is_required' => 1,
            'send_on' => MappingInterface::SEND_ON_CREATE,
            'is_active' => 1,
            'level' => 'locked',
            'is_locked' => true,
            'is_own_level' => false,
        ];
    }

    /**
     * Where each locked field comes from, and how it is sent.
     *
     * @param string $entityType
     * @return array
     */
    private function describe(string $entityType): array
    {
        if ($entityType === MappingInterface::ORDER_LINE) {
            return $this->describeLine();
        }

        if ($entityType === MappingInterface::PRODUCT) {
            return $this->describeProduct();
        }

        $text = MappingInterface::AS_TEXT;
        $fields = [
            'partner_id' => [(string)__('Customer, found by email'), 'integer'],
            'partner_invoice_id' => [(string)__('Billing address'), 'integer'],
            'partner_shipping_id' => [(string)__('Shipping address'), 'integer'],
            'client_order_ref' => [(string)__('Order number'), $text],
            'order_line' => [(string)__('Items, shipping and discount'), 'lines'],
            'pricelist_id' => [(string)__('Price list in the order currency'), 'integer'],
            'currency_id' => [(string)__('Order currency'), 'integer'],
            'parent_id' => [(string)__('Customer the address belongs to'), 'integer'],
            'type' => [(string)__('Address type: invoice or delivery'), $text],
            'email' => [(string)__('Customer email'), $text],
        ];
        $address = [
            'name' => [(string)__('Company and person of the address'), $text],
            'street' => [(string)__('First street line'), $text],
            'street2' => [(string)__('Other street lines'), $text],
            'zip' => [(string)__('Postcode'), $text],
            'city' => [(string)__('City'), $text],
            'country_id' => [(string)__('Country'), 'integer'],
            'state_id' => [(string)__('Region'), 'integer'],
            'phone' => [(string)__('Telephone'), $text],
        ];

        return $fields + $address;
    }

    /**
     * The locked fields of an order line.
     *
     * @return array
     */
    private function describeLine(): array
    {
        return [
            'order_id' => [(string)__('The exported order'), 'integer'],
            'product_id' => [(string)__('Product, found by SKU'), 'integer'],
            'name' => [(string)__('Item name'), MappingInterface::AS_TEXT],
            'product_uom_qty' => [(string)__('Ordered quantity'), MappingInterface::AS_DECIMAL],
            'price_unit' => [(string)__('Price without tax'), MappingInterface::AS_DECIMAL],
            'tax_ids' => [(string)__('Odoo tax of the tax rate'), 'integer'],
        ];
    }

    /**
     * The locked fields of a product.
     *
     * @return array
     */
    private function describeProduct(): array
    {
        $type = [(string)__('Product type, set when the product is created'), MappingInterface::AS_TEXT];

        return [
            'name' => [(string)__('Product name'), MappingInterface::AS_TEXT],
            'default_code' => [(string)__('SKU'), MappingInterface::AS_TEXT],
            'weight' => [(string)__('Weight'), MappingInterface::AS_DECIMAL],
            'list_price' => [(string)__('Price without tax'), MappingInterface::AS_DECIMAL],
            'type' => $type,
            'detailed_type' => $type,
            'is_storable' => $type,
        ];
    }
}
