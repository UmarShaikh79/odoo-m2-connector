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

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\AbstractSimpleObject;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * Reads the Magento value of one mapping for an order.
 *
 * @since 1.0.0
 */
class ReadMagentoValueService
{
    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private $customerRepository;

    /**
     * @param CustomerRepositoryInterface $customerRepository
     */
    public function __construct(
        CustomerRepositoryInterface $customerRepository
    ) {
        $this->customerRepository = $customerRepository;
    }

    /**
     * Read the value.
     *
     * @param MappingInterface $mapping
     * @param OrderInterface $order
     * @param object|null $record The address or order item, for mappings of those
     * @return mixed Null when there is no value
     */
    public function execute(MappingInterface $mapping, OrderInterface $order, ?object $record = null)
    {
        if ($mapping->getSourceType() === MappingInterface::SOURCE_STATIC) {
            return $mapping->getDefaultValue();
        }

        $code = (string)$mapping->getMagentoField();
        if ($mapping->getEntityType() === MappingInterface::CUSTOMER) {
            return $this->readFromCustomer($mapping, $order, $code);
        }

        $record ??= $order;
        if ($mapping->getSourceType() === MappingInterface::SOURCE_EXTENSION) {
            return $this->readExtension($record->getExtensionAttributes(), $code);
        }

        if ($mapping->getSourceType() === MappingInterface::SOURCE_PRODUCT) {
            return $this->readFromProduct($record, $code);
        }

        return $record instanceof DataObject ? $record->getData($code) : null;
    }

    /**
     * Read from the product of an order item. For a configurable item that is the chosen variant.
     *
     * A dropdown attribute is sent as its label, such as "Red", not as its internal option ID.
     *
     * @param object $item
     * @param string $code
     * @return mixed
     */
    private function readFromProduct(object $item, string $code)
    {
        $variant = $item->getProductType() === Configurable::TYPE_CODE ? ($item->getChildrenItems()[0] ?? null) : null;
        $product = ($variant ?? $item)->getProduct();
        if (!$product) {
            return null;
        }

        return $this->readAttribute($product, $code);
    }

    /**
     * Read a value of a product. Dropdowns give their label.
     *
     * @param ProductInterface $product
     * @param string $code
     * @return mixed
     */
    public function readAttribute(ProductInterface $product, string $code)
    {
        $value = $product->getData($code);
        $attribute = $product->getResource()->getAttribute($code);
        if ($value === null) {
            return $value;
        }

        if (!$attribute) {
            return $value;
        }

        if (!$attribute->usesSource()) {
            return $value;
        }

        $label = $attribute->getSource()->getOptionText($value);
        if (is_array($label)) {
            return implode(', ', $label);
        }

        return $label === false ? $value : (string)$label;
    }

    /**
     * Read from the customer of the order. A guest has no customer record.
     *
     * @param MappingInterface $mapping
     * @param OrderInterface $order
     * @param string $code
     * @return mixed
     */
    private function readFromCustomer(MappingInterface $mapping, OrderInterface $order, string $code)
    {
        $customerId = (int)$order->getCustomerId();
        if (!$customerId) {
            return null;
        }

        try {
            $customer = $this->customerRepository->getById($customerId);
        } catch (NoSuchEntityException $e) {
            return null;
        }

        if ($mapping->getSourceType() === MappingInterface::SOURCE_EXTENSION) {
            return $this->readExtension($customer->getExtensionAttributes(), $code);
        }

        $custom = $customer->getCustomAttribute($code);
        if ($custom) {
            return $custom->getValue();
        }

        return $customer instanceof AbstractSimpleObject ? ($customer->__toArray()[$code] ?? null) : null;
    }

    /**
     * Read one extension attribute.
     *
     * @param object|null $attributes
     * @param string $code
     * @return mixed
     */
    private function readExtension(?object $attributes, string $code)
    {
        $getter = 'get' . str_replace('_', '', ucwords($code, '_'));
        if (!$attributes) {
            return null;
        }

        if (!method_exists($attributes, $getter)) {
            return null;
        }

        return $attributes->$getter();
    }
}
