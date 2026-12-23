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

namespace MageTips\Odoo\Api\Data;

/**
 * One field mapping between Magento and Odoo, for one store level.
 *
 * @since 1.0.0
 */
interface MappingInterface
{
    public const TABLE_NAME = 'magetips_odoo_mapping';
    public const ENTITY_ID = 'entity_id';
    public const ENTITY_TYPE = 'entity_type';
    public const SCOPE = 'scope';
    public const SCOPE_ID = 'scope_id';
    public const DIRECTION = 'direction';
    public const ODOO_MODEL = 'odoo_model';
    public const ODOO_FIELD = 'odoo_field';
    public const SOURCE_TYPE = 'source_type';
    public const MAGENTO_FIELD = 'magento_field';
    public const CONVERSION = 'conversion';
    public const VALUE_MAP = 'value_map';
    public const DEFAULT_VALUE = 'default_value';
    public const IS_REQUIRED = 'is_required';
    public const SEND_ON = 'send_on';
    public const IS_ACTIVE = 'is_active';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';

    public const ORDER = 'order';
    public const CUSTOMER = 'customer';
    public const BILLING_ADDRESS = 'billing_address';
    public const SHIPPING_ADDRESS = 'shipping_address';
    public const ORDER_LINE = 'order_line';
    public const PRODUCT = 'product';
    public const EXPORT = 'export';
    public const SEND_ON_CREATE = 'create';
    public const SEND_ON_UPDATE = 'update';
    public const SEND_ALWAYS = 'both';
    public const SOURCE_ATTRIBUTE = 'attribute';
    public const SOURCE_ORDER_COLUMN = 'order_column';
    public const SOURCE_EXTENSION = 'extension';
    public const SOURCE_STATIC = 'static';
    public const SOURCE_ADDRESS_COLUMN = 'address_column';
    public const SOURCE_ITEM_COLUMN = 'item_column';
    public const SOURCE_PRODUCT = 'product';

    public const DEFAULT_LEVEL = 'default';
    public const WEBSITE_LEVEL = 'websites';
    public const STORE_LEVEL = 'stores';

    public const AS_TEXT = 'text';
    public const AS_INTEGER = 'integer';
    public const AS_DECIMAL = 'decimal';
    public const AS_BOOLEAN = 'boolean';
    public const AS_DATE = 'date';
    public const AS_DATETIME = 'datetime';

    /** Odoo model of each entity. */
    public const ODOO_MODELS = [
        self::ORDER => 'sale.order',
        self::CUSTOMER => 'res.partner',
        self::BILLING_ADDRESS => 'res.partner',
        self::SHIPPING_ADDRESS => 'res.partner',
        self::ORDER_LINE => 'sale.order.line',
        self::PRODUCT => 'product.product',
    ];

    /** Admin action of each entity's mapping list. An underscore in an address would mean a subfolder. */
    public const LIST_ACTIONS = [
        self::ORDER => 'order',
        self::CUSTOMER => 'customer',
        self::BILLING_ADDRESS => 'billingaddress',
        self::SHIPPING_ADDRESS => 'shippingaddress',
        self::ORDER_LINE => 'orderline',
        self::PRODUCT => 'product',
    ];

    /** Fields of an address contact that the connector fills and compares to reuse a contact. */
    public const ADDRESS_FIELDS = [
        'parent_id', 'type', 'name', 'street', 'street2', 'zip', 'city', 'country_id', 'state_id', 'phone',
    ];

    /** Fields the connector fills itself, per entity. A mapping must not overwrite them. */
    public const CORE_FIELDS = [
        self::ORDER => [
            'partner_id', 'partner_invoice_id', 'partner_shipping_id', 'client_order_ref', 'order_line',
            'pricelist_id', 'currency_id',
        ],
        self::CUSTOMER => ['parent_id', 'type', 'email'],
        self::BILLING_ADDRESS => self::ADDRESS_FIELDS,
        self::SHIPPING_ADDRESS => self::ADDRESS_FIELDS,
        self::ORDER_LINE => ['order_id', 'product_id', 'name', 'product_uom_qty', 'price_unit', 'tax_ids'],
        self::PRODUCT => [
            'name', 'default_code', 'weight', 'list_price', 'type', 'detailed_type', 'is_storable',
        ],
    ];

    /**
     * Get entity_id.
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Set entity_id.
     *
     * @param int|null $entityId
     * @return void
     */
    public function setEntityId(?int $entityId): void;

    /**
     * Get entity_type.
     *
     * @return string|null
     */
    public function getEntityType(): ?string;

    /**
     * Set entity_type.
     *
     * @param string|null $entityType
     * @return void
     */
    public function setEntityType(?string $entityType): void;

    /**
     * Get scope.
     *
     * @return string|null
     */
    public function getScope(): ?string;

    /**
     * Set scope.
     *
     * @param string|null $scope
     * @return void
     */
    public function setScope(?string $scope): void;

    /**
     * Get scope_id.
     *
     * @return int|null
     */
    public function getScopeId(): ?int;

    /**
     * Set scope_id.
     *
     * @param int|null $scopeId
     * @return void
     */
    public function setScopeId(?int $scopeId): void;

    /**
     * Get direction.
     *
     * @return string|null
     */
    public function getDirection(): ?string;

    /**
     * Set direction.
     *
     * @param string|null $direction
     * @return void
     */
    public function setDirection(?string $direction): void;

    /**
     * Get odoo_model.
     *
     * @return string|null
     */
    public function getOdooModel(): ?string;

    /**
     * Set odoo_model.
     *
     * @param string|null $odooModel
     * @return void
     */
    public function setOdooModel(?string $odooModel): void;

    /**
     * Get odoo_field.
     *
     * @return string|null
     */
    public function getOdooField(): ?string;

    /**
     * Set odoo_field.
     *
     * @param string|null $odooField
     * @return void
     */
    public function setOdooField(?string $odooField): void;

    /**
     * Get source_type.
     *
     * @return string|null
     */
    public function getSourceType(): ?string;

    /**
     * Set source_type.
     *
     * @param string|null $sourceType
     * @return void
     */
    public function setSourceType(?string $sourceType): void;

    /**
     * Get magento_field.
     *
     * @return string|null
     */
    public function getMagentoField(): ?string;

    /**
     * Set magento_field.
     *
     * @param string|null $magentoField
     * @return void
     */
    public function setMagentoField(?string $magentoField): void;

    /**
     * Get conversion.
     *
     * @return string|null
     */
    public function getConversion(): ?string;

    /**
     * Set conversion.
     *
     * @param string|null $conversion
     * @return void
     */
    public function setConversion(?string $conversion): void;

    /**
     * Get value_map.
     *
     * @return string|null
     */
    public function getValueMap(): ?string;

    /**
     * Set value_map.
     *
     * @param string|null $valueMap
     * @return void
     */
    public function setValueMap(?string $valueMap): void;

    /**
     * Get default_value.
     *
     * @return string|null
     */
    public function getDefaultValue(): ?string;

    /**
     * Set default_value.
     *
     * @param string|null $defaultValue
     * @return void
     */
    public function setDefaultValue(?string $defaultValue): void;

    /**
     * Get is_required.
     *
     * @return bool|null
     */
    public function getIsRequired(): ?bool;

    /**
     * Set is_required.
     *
     * @param bool|null $isRequired
     * @return void
     */
    public function setIsRequired(?bool $isRequired): void;

    /**
     * Get send_on.
     *
     * @return string|null
     */
    public function getSendOn(): ?string;

    /**
     * Set send_on.
     *
     * @param string|null $sendOn
     * @return void
     */
    public function setSendOn(?string $sendOn): void;

    /**
     * Get is_active.
     *
     * @return bool|null
     */
    public function getIsActive(): ?bool;

    /**
     * Set is_active.
     *
     * @param bool|null $isActive
     * @return void
     */
    public function setIsActive(?bool $isActive): void;

    /**
     * Get created_at.
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Set created_at.
     *
     * @param string|null $createdAt
     * @return void
     */
    public function setCreatedAt(?string $createdAt): void;

    /**
     * Get updated_at.
     *
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * Set updated_at.
     *
     * @param string|null $updatedAt
     * @return void
     */
    public function setUpdatedAt(?string $updatedAt): void;

    /**
     * Get all values.
     *
     * @return array
     */
    public function toArray(): array;
}
