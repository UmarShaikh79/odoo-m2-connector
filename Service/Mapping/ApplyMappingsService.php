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
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Exception\MappingException;

/**
 * Builds the extra Odoo values of an order, its lines, its addresses or its customer.
 *
 * @since 1.0.0
 */
class ApplyMappingsService
{
    /** @var \MageTips\Odoo\Service\Mapping\ResolveMappingsService */
    private $resolveMappings;

    /** @var \MageTips\Odoo\Service\Mapping\ReadMagentoValueService */
    private $readValue;

    /** @var \MageTips\Odoo\Service\Mapping\ConvertValueService */
    private $convertValue;

    /**
     * @param ResolveMappingsService $resolveMappings
     * @param ReadMagentoValueService $readValue
     * @param ConvertValueService $convertValue
     */
    public function __construct(
        ResolveMappingsService $resolveMappings,
        ReadMagentoValueService $readValue,
        ConvertValueService $convertValue
    ) {
        $this->resolveMappings = $resolveMappings;
        $this->readValue = $readValue;
        $this->convertValue = $convertValue;
    }

    /**
     * Get the mapped values.
     *
     * @param string $entityType
     * @param OrderInterface $order
     * @param bool $isNew Whether the Odoo record is being created
     * @param object|null $record The address or order item, for mappings of those
     * @return array<string, mixed> Odoo field to value
     * @throws MappingException
     */
    public function execute(
        string $entityType,
        OrderInterface $order,
        bool $isNew,
        ?object $record = null
    ): array {
        $values = [];
        foreach ($this->resolveMappings->execute($entityType, (int)$order->getStoreId()) as $mapping) {
            if (!$this->isSentNow($mapping, $isNew)) {
                continue;
            }

            $raw = $this->readValue->execute($mapping, $order, $record);
            $this->addValue($values, $mapping, $raw);
        }

        return $values;
    }

    /**
     * Get the mapped values of a product. Products have no store, so only the default level counts.
     *
     * @param ProductInterface $product
     * @param bool $isNew
     * @return array Odoo field to value
     * @throws MappingException
     */
    public function executeForProduct(ProductInterface $product, bool $isNew): array
    {
        $values = [];
        foreach ($this->resolveMappings->execute(MappingInterface::PRODUCT, 0) as $mapping) {
            if (!$this->isSentNow($mapping, $isNew)) {
                continue;
            }

            $isStatic = $mapping->getSourceType() === MappingInterface::SOURCE_STATIC;
            $raw = $isStatic
                ? $mapping->getDefaultValue()
                : $this->readValue->readAttribute($product, (string)$mapping->getMagentoField());
            $this->addValue($values, $mapping, $raw);
        }

        return $values;
    }

    /**
     * Convert one value and add it. An empty value is left out.
     *
     * @param array $values
     * @param MappingInterface $mapping
     * @param mixed $raw
     * @return void
     * @throws MappingException
     */
    private function addValue(array &$values, MappingInterface $mapping, mixed $raw): void
    {
        $value = $this->convertValue->execute($mapping, $raw);
        if ($value === null) {
            $this->assertOptional($mapping);
            return;
        }

        $values[$mapping->getOdooField()] = $value;
    }

    /**
     * Is the mapping meant for this kind of write?
     *
     * @param MappingInterface $mapping
     * @param bool $isNew
     * @return bool
     */
    private function isSentNow(MappingInterface $mapping, bool $isNew): bool
    {
        $skipped = $isNew ? MappingInterface::SEND_ON_UPDATE : MappingInterface::SEND_ON_CREATE;

        return $mapping->getSendOn() !== $skipped;
    }

    /**
     * Stop when a required value is missing.
     *
     * @param MappingInterface $mapping
     * @return void
     * @throws MappingException
     */
    private function assertOptional(MappingInterface $mapping): void
    {
        if (!$mapping->getIsRequired()) {
            return;
        }

        throw new MappingException(__('The required field %1 has no value', $mapping->getOdooField()));
    }
}
