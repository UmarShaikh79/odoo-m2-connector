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

use Magento\Catalog\Api\ProductAttributeRepositoryInterface;
use Magento\Customer\Api\CustomerMetadataInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\ExtensionAttribute\Config as ExtensionAttributeConfig;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Field\FieldOption;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Mapper\Field\ColumnMapper;
use MageTips\Odoo\Mapper\Field\CustomerAttributeMapper;
use MageTips\Odoo\Mapper\Field\ExtensionAttributeMapper;
use MageTips\Odoo\Mapper\Field\ProductAttributeMapper;
use MageTips\Odoo\Model\ResourceModel\OrderColumnResource;

/**
 * Lists the Magento fields an entity can send, including custom ones.
 *
 * @since 1.0.0
 */
class GetMagentoFieldsService
{
    /** Extension attributes of these types hold one value and can be sent. */
    private const SIMPLE_TYPES = ['string', 'int', 'integer', 'float', 'bool', 'boolean'];

    /** @var \MageTips\Odoo\Model\ResourceModel\OrderColumnResource */
    private $orderColumns;

    /** @var \Magento\Customer\Api\CustomerMetadataInterface */
    private $customerMetadata;

    /** @var \Magento\Catalog\Api\ProductAttributeRepositoryInterface */
    private $productAttributes;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /** @var \Magento\Framework\Api\ExtensionAttribute\Config */
    private $extensionConfig;

    /** @var \MageTips\Odoo\Mapper\Field\ColumnMapper */
    private $columnMapper;

    /** @var \MageTips\Odoo\Mapper\Field\CustomerAttributeMapper */
    private $attributeMapper;

    /** @var \MageTips\Odoo\Mapper\Field\ProductAttributeMapper */
    private $productMapper;

    /** @var \MageTips\Odoo\Mapper\Field\ExtensionAttributeMapper */
    private $extensionMapper;

    /**
     * @param OrderColumnResource $orderColumns
     * @param CustomerMetadataInterface $customerMetadata
     * @param ProductAttributeRepositoryInterface $productAttributes
     * @param SearchCriteriaBuilder $criteriaBuilder
     * @param ExtensionAttributeConfig $extensionConfig
     * @param ColumnMapper $columnMapper
     * @param CustomerAttributeMapper $attributeMapper
     * @param ProductAttributeMapper $productMapper
     * @param ExtensionAttributeMapper $extensionMapper
     */
    public function __construct(
        OrderColumnResource $orderColumns,
        CustomerMetadataInterface $customerMetadata,
        ProductAttributeRepositoryInterface $productAttributes,
        SearchCriteriaBuilder $criteriaBuilder,
        ExtensionAttributeConfig $extensionConfig,
        ColumnMapper $columnMapper,
        CustomerAttributeMapper $attributeMapper,
        ProductAttributeMapper $productMapper,
        ExtensionAttributeMapper $extensionMapper
    ) {
        $this->orderColumns = $orderColumns;
        $this->customerMetadata = $customerMetadata;
        $this->productAttributes = $productAttributes;
        $this->criteriaBuilder = $criteriaBuilder;
        $this->extensionConfig = $extensionConfig;
        $this->columnMapper = $columnMapper;
        $this->attributeMapper = $attributeMapper;
        $this->productMapper = $productMapper;
        $this->extensionMapper = $extensionMapper;
    }

    /**
     * Get the fields of an entity.
     *
     * @param string $entityType
     * @return FieldOption[]
     * @throws MappingException
     */
    public function execute(string $entityType): array
    {
        return match ($entityType) {
            MappingInterface::ORDER => array_merge(
                $this->getColumns('sales_order', MappingInterface::SOURCE_ORDER_COLUMN),
                $this->getExtensionAttributes(OrderInterface::class)
            ),
            MappingInterface::CUSTOMER => array_merge(
                $this->getCustomerAttributes(),
                $this->getExtensionAttributes(CustomerInterface::class)
            ),
            MappingInterface::BILLING_ADDRESS, MappingInterface::SHIPPING_ADDRESS => array_merge(
                $this->getColumns('sales_order_address', MappingInterface::SOURCE_ADDRESS_COLUMN),
                $this->getExtensionAttributes(OrderAddressInterface::class)
            ),
            MappingInterface::ORDER_LINE => array_merge(
                $this->getColumns('sales_order_item', MappingInterface::SOURCE_ITEM_COLUMN),
                $this->getProductAttributes(),
                $this->getExtensionAttributes(OrderItemInterface::class)
            ),
            MappingInterface::PRODUCT => $this->getProductAttributes(),
            default => throw new MappingException(__('Unknown entity "%1"', $entityType)),
        };
    }

    /**
     * Get the columns of an order table.
     *
     * @param string $table
     * @param string $sourceType
     * @return FieldOption[]
     */
    private function getColumns(string $table, string $sourceType): array
    {
        $fields = [];
        foreach ($this->orderColumns->getColumns($table) as $column => $type) {
            $fields[] = $this->columnMapper->map($column, $type, $sourceType);
        }

        return $fields;
    }

    /**
     * Get the customer attributes.
     *
     * @return FieldOption[]
     */
    private function getCustomerAttributes(): array
    {
        $fields = [];
        foreach ($this->customerMetadata->getAllAttributesMetadata() as $attribute) {
            $fields[] = $this->attributeMapper->map($attribute);
        }

        return $fields;
    }

    /**
     * Get the product attributes.
     *
     * @return FieldOption[]
     */
    private function getProductAttributes(): array
    {
        $criteria = $this->criteriaBuilder->create();
        $fields = [];
        foreach ($this->productAttributes->getList($criteria)->getItems() as $attribute) {
            $fields[] = $this->productMapper->map($attribute);
        }

        return $fields;
    }

    /**
     * Get the extension attributes with a single value.
     *
     * @param string $dataInterface
     * @return FieldOption[]
     */
    private function getExtensionAttributes(string $dataInterface): array
    {
        $attributes = $this->extensionConfig->get()[$dataInterface] ?? [];
        $fields = [];
        foreach ($attributes as $code => $definition) {
            if (!in_array($definition['type'], self::SIMPLE_TYPES, true)) {
                continue;
            }

            $fields[] = $this->extensionMapper->map($code, $definition['type']);
        }

        return $fields;
    }
}
