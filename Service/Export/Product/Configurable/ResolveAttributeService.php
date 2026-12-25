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

namespace MageTips\Odoo\Service\Export\Product\Configurable;

use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Data\Product\OdooAttribute;
use MageTips\Odoo\Data\Product\OdooAttributeFactory;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds or creates the Odoo attributes and values of a configurable product.
 *
 * @since 1.0.0
 */
class ResolveAttributeService
{
    /** @var LockService */
    private $lock;

    /** @var OdooClient */
    private $odoo;

    /** @var OdooAttributeFactory */
    private $attributeFactory;

    /**
     * @param LockService $lock
     * @param OdooClient $odoo
     * @param OdooAttributeFactory $attributeFactory
     */
    public function __construct(
        LockService $lock,
        OdooClient $odoo,
        OdooAttributeFactory $attributeFactory
    ) {
        $this->lock = $lock;
        $this->odoo = $odoo;
        $this->attributeFactory = $attributeFactory;
    }

    /**
     * Get the attributes with the values all variants need.
     *
     * @param Configurable $configurable
     * @return OdooAttribute[] By attribute label
     */
    public function execute(Configurable $configurable): array
    {
        $attributes = [];
        foreach ($configurable->getAttributeLabels() as $label) {
            $attributeId = $this->getAttributeId($label);
            $valueIds = [];
            foreach ($configurable->getVariants() as $variant) {
                $option = $variant->getOptions()[$label];
                $valueIds[$option] ??= $this->getValueId($attributeId, $option);
            }

            $attribute = $this->attributeFactory->create();
            $attribute->setAttributeId($attributeId);
            $attribute->setValueIds($valueIds);
            $attributes[$label] = $attribute;
        }

        return $attributes;
    }

    /**
     * Find or create an attribute.
     *
     * Only a "dynamic" attribute lets Odoo keep just the variants Magento has. A merchant's attribute with the
     * same name and another setting is left alone.
     *
     * @param string $label
     * @return int
     */
    private function getAttributeId(string $label): int
    {
        $found = $this->find('product.attribute', [['name', '=', $label], ['create_variant', '=', 'dynamic']]);

        return $found ?: $this->lock->execute(LockService::SHARED, fn () => $this->findOrCreate($label));
    }

    /**
     * Find or create the attribute, while no other consumer can.
     *
     * @param string $label
     * @return int
     */
    private function findOrCreate(string $label): int
    {
        $found = $this->find('product.attribute', [['name', '=', $label], ['create_variant', '=', 'dynamic']]);
        if ($found) {
            return $found;
        }

        if ($this->find('product.attribute', [['name', '=', $label]])) {
            $label .= ' (Magento)';
            $found = $this->find('product.attribute', [['name', '=', $label], ['create_variant', '=', 'dynamic']]);
        }

        return $found ?: $this->create('product.attribute', ['name' => $label, 'create_variant' => 'dynamic']);
    }

    /**
     * Find or create a value.
     *
     * @param int $attributeId
     * @param string $name
     * @return int
     */
    private function getValueId(int $attributeId, string $name): int
    {
        $domain = [['attribute_id', '=', $attributeId], ['name', '=', $name]];
        $values = ['attribute_id' => $attributeId, 'name' => $name];

        return $this->find('product.attribute.value', $domain)
            ?: $this->lock->execute(LockService::SHARED, fn () => $this->find('product.attribute.value', $domain)
                ?: $this->create('product.attribute.value', $values));
    }

    /**
     * Find one record.
     *
     * @param string $model
     * @param array $domain
     * @return int 0 if there is none
     */
    private function find(string $model, array $domain): int
    {
        $ids = $this->odoo->call($model, 'search', ['domain' => $domain, 'limit' => 1]);

        return (int)($ids[0] ?? 0);
    }

    /**
     * Create the product.
     *
     * @param string $model
     * @param array $values
     * @return int
     */
    private function create(string $model, array $values): int
    {
        $ids = $this->odoo->call($model, 'create', ['vals_list' => [$values]]);

        return (int)$ids[0];
    }
}
