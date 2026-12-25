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

namespace MageTips\Odoo\System;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageTips\Odoo\System\Config\Source\StockDirection;
use Psr\Log\LoggerInterface;

/**
 * Reads the connector's system configuration.
 *
 * @since 1.0.0
 */
class Config
{
    public const XML_PATH_ENABLED = 'magetips_odoo/general/enabled';
    public const XML_PATH_ORDER_STATUSES = 'magetips_odoo/general/order_statuses';
    public const XML_PATH_STOCK_DIRECTION = 'magetips_odoo/general/stock_direction';
    public const XML_PATH_SHIPMENT_IMPORT = 'magetips_odoo/general/shipment_import';
    public const XML_PATH_ODOO_LOCATION = 'magetips_odoo/general/odoo_location';
    public const XML_PATH_SOURCE_CODE = 'magetips_odoo/general/source_code';
    public const XML_PATH_VERSION = 'magetips_odoo/general/version';
    public const XML_PATH_LOGIN = 'magetips_odoo/general/login';
    public const ODOO_VERSIONS = [17, 18, 19, 20];
    private const DEFAULT_VERSION = 19;
    public const XML_PATH_BASE_URI = 'magetips_odoo/general/base_uri';
    public const XML_PATH_DATABASE = 'magetips_odoo/general/database';
    public const XML_PATH_API_KEY = 'magetips_odoo/general/api_key';
    public const XML_PATH_SHIPPING_SKU = 'magetips_odoo/general/shipping_sku';
    public const XML_PATH_DISCOUNT_SKU = 'magetips_odoo/general/discount_sku';
    public const XML_PATH_TAX_MAP = 'magetips_odoo/general/tax_map';
    public const XML_PATH_PAYMENT_JOURNALS = 'magetips_odoo/general/payment_journals';
    public const XML_PATH_CONFIRM_METHODS = 'magetips_odoo/general/confirm_payment_methods';
    public const XML_PATH_CREDITMEMO_EXPORT = 'magetips_odoo/general/creditmemo_export';
    public const XML_PATH_PRODUCT_EXPORT = 'magetips_odoo/general/product_export';
    public const XML_PATH_CATEGORY_EXPORT = 'magetips_odoo/general/category_export';
    public const XML_PATH_CONFIGURABLE_EXPORT = 'magetips_odoo/general/configurable_export';
    public const XML_PATH_RETRY_DELAYS = 'magetips_odoo/general/retry_delays';
    public const XML_PATH_STORE_PAYLOADS = 'magetips_odoo/payload/store';
    public const XML_PATH_RETENTION_DAYS = 'magetips_odoo/payload/retention_days';
    private const DEFAULT_RETENTION_DAYS = 30;
    public const XML_PATH_DEBUG = 'magetips_odoo/general/debug';

    /** Used when the setting is empty or holds no usable number. */
    private const DEFAULT_RETRY_DELAYS = [60, 300, 900, 3600];

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private $scopeConfig;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private $storeManager;

    /** @var \Magento\Framework\Encryption\EncryptorInterface */
    private $encryptor;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param EncryptorInterface $encryptor
     * @param LoggerInterface $logger
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        EncryptorInterface $encryptor,
        LoggerInterface $logger
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->encryptor = $encryptor;
        $this->logger = $logger;
    }

    /**
     * Is order export switched on?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_ENABLED, $storeId);
    }

    /**
     * Get the order statuses that start an export.
     *
     * @param int|null $storeId Current store if not given
     * @return string[] Empty means every order, as soon as it is placed
     */
    public function getExportStatuses(?int $storeId = null): array
    {
        $value = (string)$this->getConfigValue(self::XML_PATH_ORDER_STATUSES, $storeId);
        $statuses = explode(',', $value);

        // Drops the empty "Please Select" entry.
        return array_values(array_filter($statuses));
    }

    /**
     * Does stock come from Odoo?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isStockImportEnabled(?int $storeId = null): bool
    {
        return $this->getConfigValue(self::XML_PATH_STOCK_DIRECTION, $storeId) === StockDirection::ODOO_TO_MAGENTO;
    }

    /**
     * Is stock sent to Odoo?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isStockExportEnabled(?int $storeId = null): bool
    {
        return $this->getConfigValue(self::XML_PATH_STOCK_DIRECTION, $storeId) === StockDirection::MAGENTO_TO_ODOO;
    }

    /**
     * Are deliveries of Odoo turned into Magento shipments?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isShipmentImportEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_SHIPMENT_IMPORT, $storeId);
    }

    /**
     * Get the Odoo location whose stock is set, for example WH/Stock.
     *
     * @param int|null $storeId Current store if not given
     * @return string Empty for the stock location of the first warehouse
     */
    public function getOdooLocation(?int $storeId = null): string
    {
        return trim((string)$this->getConfigValue(self::XML_PATH_ODOO_LOCATION, $storeId));
    }

    /**
     * Get the inventory source for Odoo stock.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getSourceCode(?int $storeId = null): string
    {
        return $this->getConfigValue(self::XML_PATH_SOURCE_CODE, $storeId) ?: 'default';
    }

    /**
     * Get the major version of the Odoo server.
     *
     * @param int|null $storeId Current store if not given
     * @return int
     */
    public function getOdooVersion(?int $storeId = null): int
    {
        $version = (int)$this->getConfigValue(self::XML_PATH_VERSION, $storeId);
        if (!in_array($version, self::ODOO_VERSIONS, true)) {
            return self::DEFAULT_VERSION;
        }

        return $version;
    }

    /**
     * Get the login of the Odoo user. Only Odoo 17 and 18 need it.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getLogin(?int $storeId = null): string
    {
        return (string)$this->getConfigValue(self::XML_PATH_LOGIN, $storeId);
    }

    /**
     * Get the Odoo URL without a trailing slash.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getBaseUri(?int $storeId = null): string
    {
        return rtrim((string)$this->getConfigValue(self::XML_PATH_BASE_URI, $storeId), '/');
    }

    /**
     * Get the Odoo database name.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getDatabase(?int $storeId = null): string
    {
        return (string)$this->getConfigValue(self::XML_PATH_DATABASE, $storeId);
    }

    /**
     * Get the decrypted API key.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getApiKey(?int $storeId = null): string
    {
        return $this->encryptor->decrypt((string)$this->getConfigValue(self::XML_PATH_API_KEY, $storeId));
    }

    /**
     * Get the Odoo SKU used for shipping lines.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getShippingSku(?int $storeId = null): string
    {
        return $this->getConfigValue(self::XML_PATH_SHIPPING_SKU, $storeId) ?: 'SHIPPING';
    }

    /**
     * Get the Odoo SKU used for discount lines.
     *
     * @param int|null $storeId Current store if not given
     * @return string
     */
    public function getDiscountSku(?int $storeId = null): string
    {
        return $this->getConfigValue(self::XML_PATH_DISCOUNT_SKU, $storeId) ?: 'DISCOUNT';
    }

    /**
     * Get the optional tax mapping "19:5,7:6" (tax percent : Odoo tax ID).
     *
     * @param int|null $storeId Current store if not given
     * @return array<string, int>
     */
    public function getTaxMap(?int $storeId = null): array
    {
        $value = $this->getConfigValue(self::XML_PATH_TAX_MAP, $storeId);
        if (empty($value)) {
            return [];
        }

        $taxMap = [];
        $pairs = explode(',', $value);
        foreach ($pairs as $pair) {
            $parts = explode(':', $pair);
            if (count($parts) !== 2) {
                continue;
            }

            $percent = trim($parts[0]);
            $taxId = (int)trim($parts[1]);
            if (!is_numeric($percent)) {
                continue;
            }

            if ($taxId <= 0) {
                continue;
            }

            $taxMap[$percent] = $taxId;
        }

        return $taxMap;
    }

    /**
     * Get the payment methods whose orders are confirmed in Odoo.
     *
     * @param int|null $storeId Current store if not given
     * @return string[] Empty when orders stay quotations
     */
    public function getConfirmPaymentMethods(?int $storeId = null): array
    {
        $value = (string)$this->getConfigValue(self::XML_PATH_CONFIRM_METHODS, $storeId);

        return array_values(array_filter(explode(',', $value), 'strlen'));
    }

    /**
     * Get the Odoo journal of each payment method that is sent as a payment.
     *
     * @param int|null $storeId Current store if not given
     * @return array<string, string> Magento method code to Odoo journal code
     */
    public function getPaymentJournals(?int $storeId = null): array
    {
        $value = (string)$this->getConfigValue(self::XML_PATH_PAYMENT_JOURNALS, $storeId);
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $rows = json_decode($value, true);
        if (!is_array($rows)) {
            return [];
        }

        $journals = [];
        foreach ($rows as $row) {
            $method = trim((string)($row['method'] ?? ''));
            $journal = trim((string)($row['journal'] ?? ''));
            if ($method === '') {
                continue;
            }

            if ($journal === '') {
                continue;
            }

            $journals[$method] = $journal;
        }

        return $journals;
    }

    /**
     * Are products and prices sent to Odoo?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isProductExportEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_PRODUCT_EXPORT, $storeId);
    }

    /**
     * Do new products get their category in Odoo?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isCategoryExportEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_CATEGORY_EXPORT, $storeId);
    }

    /**
     * Are configurable products sent as products with variants?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isConfigurableExportEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_CONFIGURABLE_EXPORT, $storeId);
    }

    /**
     * Are credit memos sent to Odoo?
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isCreditmemoExportEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_CREDITMEMO_EXPORT, $storeId);
    }

    /**
     * Get the seconds to wait before each retry.
     *
     * @param int|null $storeId Current store if not given
     * @return int[]
     */
    public function getRetryDelays(?int $storeId = null): array
    {
        $value = $this->getConfigValue(self::XML_PATH_RETRY_DELAYS, $storeId);
        if (empty($value)) {
            return self::DEFAULT_RETRY_DELAYS;
        }

        $delays = [];
        $parts = explode(',', $value);
        foreach ($parts as $part) {
            $seconds = (int)trim($part);
            if ($seconds <= 0) {
                continue;
            }

            $delays[] = $seconds;
        }

        if (empty($delays)) {
            return self::DEFAULT_RETRY_DELAYS;
        }

        return $delays;
    }

    /**
     * Should every Odoo call be written to the debug log?
     *
     * @param int|null $storeId Current store if not given
     * @return bool
     */
    public function isDebugEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_DEBUG, $storeId);
    }

    /**
     * Is a masked copy of the payloads kept for the admin?
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isPayloadStorageEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(self::XML_PATH_STORE_PAYLOADS, $storeId);
    }

    /**
     * Get how many days stored payloads are kept.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getPayloadRetentionDays(?int $storeId = null): int
    {
        $days = (int)$this->getConfigValue(self::XML_PATH_RETENTION_DAYS, $storeId);
        if ($days < 1) {
            return self::DEFAULT_RETENTION_DAYS;
        }

        return $days;
    }

    /**
     * Read one value in store scope, or the default value if the store cannot be found.
     *
     * @param string $path
     * @param int|null $storeId
     * @return string|null
     */
    private function getConfigValue(string $path, ?int $storeId = null): ?string
    {
        if (empty($storeId)) {
            $storeId = $this->getCurrentStoreId();
        }

        $value = $this->readValue($path, $storeId);
        if ($value === null) {
            return null;
        }

        return (string)$value;
    }

    /**
     * Get the ID of the current store.
     *
     * @return int|null Null if there is no current store
     */
    private function getCurrentStoreId(): ?int
    {
        try {
            return (int)$this->storeManager->getStore()->getId();
        } catch (NoSuchEntityException $e) {
            $this->logger->warning('Current store not found, using the default settings: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Read the raw value of a setting.
     *
     * @param string $path
     * @param int|null $storeId
     * @return mixed
     */
    private function readValue(string $path, ?int $storeId)
    {
        if ($storeId === null) {
            return $this->scopeConfig->getValue($path);
        }

        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
