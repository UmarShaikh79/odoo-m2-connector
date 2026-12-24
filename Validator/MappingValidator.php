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

namespace MageTips\Odoo\Validator;

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Exception\MappingException;

/**
 * Checks a field mapping before it is saved.
 *
 * @since 1.0.0
 */
class MappingValidator
{
    private const SCOPES = ['default', 'websites', 'stores'];

    private const SOURCES = [
        MappingInterface::SOURCE_ATTRIBUTE,
        MappingInterface::SOURCE_ORDER_COLUMN,
        MappingInterface::SOURCE_EXTENSION,
        MappingInterface::SOURCE_STATIC,
        MappingInterface::SOURCE_ADDRESS_COLUMN,
        MappingInterface::SOURCE_ITEM_COLUMN,
        MappingInterface::SOURCE_PRODUCT,
    ];

    private const SEND_ON = [
        MappingInterface::SEND_ON_CREATE,
        MappingInterface::SEND_ON_UPDATE,
        MappingInterface::SEND_ALWAYS,
    ];

    /**
     * Validate the mapping.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    public function validate(MappingInterface $mapping): void
    {
        $this->validateEntity($mapping);
        $this->validateScope($mapping);
        $this->validateOdooField($mapping);
        $this->validateSource($mapping);
        $this->validateSendOn($mapping);
    }

    /**
     * Check the entity, the direction and the Odoo model.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function validateEntity(MappingInterface $mapping): void
    {
        $model = MappingInterface::ODOO_MODELS[$mapping->getEntityType()] ?? null;
        if (!$model) {
            throw new MappingException(__('Unknown entity "%1"', $mapping->getEntityType()));
        }

        if ($mapping->getDirection() !== MappingInterface::EXPORT) {
            throw new MappingException(__('Only export mappings are supported'));
        }

        if ($mapping->getOdooModel() !== $model) {
            throw new MappingException(__('The Odoo model must be %1', $model));
        }
    }

    /**
     * The default level has no ID, a website or store level needs one.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function validateScope(MappingInterface $mapping): void
    {
        if (!in_array($mapping->getScope(), self::SCOPES, true)) {
            throw new MappingException(__('Unknown store level "%1"', $mapping->getScope()));
        }

        $isDefault = $mapping->getScope() === 'default';
        $isProduct = $mapping->getEntityType() === MappingInterface::PRODUCT;
        if ($isProduct) {
            $this->validateProductLevel($isDefault);
        }

        $hasId = (int)$mapping->getScopeId() > 0;
        if ($isDefault === $hasId) {
            throw new MappingException(__('Store level and ID do not match'));
        }
    }

    /**
     * Check the target field.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function validateOdooField(MappingInterface $mapping): void
    {
        $field = (string)$mapping->getOdooField();
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $field)) {
            throw new MappingException(__('Invalid Odoo field "%1"', $field));
        }

        if (in_array($field, MappingInterface::CORE_FIELDS[$mapping->getEntityType()], true)) {
            throw new MappingException(__('The field %1 is filled by the connector and cannot be mapped', $field));
        }
    }

    /**
     * A fixed value needs the value, everything else needs a Magento field.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function validateSource(MappingInterface $mapping): void
    {
        if (!in_array($mapping->getSourceType(), self::SOURCES, true)) {
            throw new MappingException(__('Unknown source type "%1"', $mapping->getSourceType()));
        }

        if ($mapping->getSourceType() === MappingInterface::SOURCE_STATIC) {
            $this->validateFixedValue($mapping);
            return;
        }

        if (empty($mapping->getMagentoField())) {
            throw new MappingException(__('Choose a Magento field'));
        }
    }

    /**
     * Check the fixed value.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function validateFixedValue(MappingInterface $mapping): void
    {
        if ((string)$mapping->getDefaultValue() !== '') {
            return;
        }

        throw new MappingException(__('Enter the fixed value'));
    }

    /**
     * Check when the value is sent.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function validateSendOn(MappingInterface $mapping): void
    {
        if (in_array($mapping->getSendOn(), self::SEND_ON, true)) {
            return;
        }

        throw new MappingException(__('Unknown value for "send on": %1', $mapping->getSendOn()));
    }

    /**
     * Products have one value for all stores.
     *
     * @param bool $isDefault
     * @return void
     * @throws MappingException
     */
    private function validateProductLevel(bool $isDefault): void
    {
        if ($isDefault) {
            return;
        }

        throw new MappingException(__('Product mappings work on the default level only'));
    }
}
