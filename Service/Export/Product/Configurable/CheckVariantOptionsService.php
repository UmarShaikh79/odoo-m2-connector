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

use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Exception\ProductException;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Compares the options of the variants Odoo already has with Magento, before anything is written.
 *
 * Odoo ties a variant to its values for good, so a child with other options is reported. A renamed option is
 * renamed in Odoo, if no other Odoo product uses the value.
 *
 * @since 1.0.0
 */
class CheckVariantOptionsService
{
    /** @var OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(
        OdooClient $odoo
    ) {
        $this->odoo = $odoo;
    }

    /**
     * Check the variants and rename the values of renamed options.
     *
     * @param Configurable $configurable
     * @param int[] $knownIds product.product IDs of the template, by SKU
     * @return void
     * @throws ProductException
     */
    public function execute(Configurable $configurable, array $knownIds): void
    {
        if (!$knownIds) {
            return;
        }

        $renames = $this->getRenames($configurable, $knownIds);
        foreach ($renames as $valueId => $name) {
            $this->odoo->call('product.attribute.value', 'write', ['ids' => [$valueId], 'vals' => ['name' => $name]]);
        }
    }

    /**
     * Get the values to rename. Everything is checked before the first one is written.
     *
     * @param Configurable $configurable
     * @param int[] $knownIds
     * @return string[] New names by product.attribute.value ID
     * @throws ProductException
     */
    private function getRenames(Configurable $configurable, array $knownIds): array
    {
        $current = $this->getCurrentValues($knownIds);
        $renames = [];
        $taken = [];
        foreach ($configurable->getVariants() as $variant) {
            $sku = (string)$variant->getProduct()->getSku();
            foreach ($variant->getOptions() as $label => $option) {
                $value = $current[$knownIds[$sku] ?? 0][$label] ?? null;
                if ($value === null || $value['name'] === $option) {
                    continue;
                }

                // Children that shared the old name must all have the same new one, and two values cannot get
                // one name: Odoo would refuse the second after the first is renamed.
                $renames[$value['id']] ??= $option;
                $taken[$label][$option] ??= $value['id'];
                $isClash = $renames[$value['id']] !== $option || $taken[$label][$option] !== $value['id'];
                if ($isClash || !$this->isRename($configurable, $label, $value, $option)) {
                    throw $this->createMismatch($sku, $value['name'], $option);
                }
            }
        }

        return $renames;
    }

    /**
     * Get the values each variant has now.
     *
     * @param int[] $knownIds
     * @return array Value ID and name, by product.product ID and attribute label
     */
    private function getCurrentValues(array $knownIds): array
    {
        $variants = $this->odoo->call('product.product', 'read', [
            'ids' => array_values($knownIds),
            'fields' => ['product_template_attribute_value_ids'],
        ]);
        $ids = array_merge([], ...array_column($variants, 'product_template_attribute_value_ids'));
        $rows = $this->odoo->call('product.template.attribute.value', 'read', [
            'ids' => array_values(array_unique($ids)),
            'fields' => ['attribute_id', 'product_attribute_value_id', 'name'],
        ]);
        $values = array_column($rows, null, 'id');
        $current = [];
        foreach ($variants as $variant) {
            foreach ($variant['product_template_attribute_value_ids'] as $id) {
                $label = str_replace(' (Magento)', '', (string)$values[$id]['attribute_id'][1]);
                $current[(int)$variant['id']][$label] = [
                    'id' => (int)$values[$id]['product_attribute_value_id'][0],
                    'name' => (string)$values[$id]['name'],
                ];
            }
        }

        return $current;
    }

    /**
     * Was the option renamed, and is it safe to rename the Odoo value?
     *
     * @param Configurable $configurable
     * @param string $label
     * @param array $value The value the variant has now
     * @param string $option The option it has in Magento
     * @return bool
     */
    private function isRename(Configurable $configurable, string $label, array $value, string $option): bool
    {
        // The old name is still an option: the child was given another one.
        if (in_array($value['name'], $configurable->getAllOptions()[$label] ?? [], true)) {
            return false;
        }

        return $this->isUsedOnce($value['id']) && !$this->hasValue($value['id'], $option);
    }

    /**
     * Is the value on one Odoo product only?
     *
     * @param int $valueId
     * @return bool
     */
    private function isUsedOnce(int $valueId): bool
    {
        $lines = $this->odoo->call('product.template.attribute.line', 'search', [
            'domain' => [['value_ids', 'in', [$valueId]]],
            'limit' => 2,
        ]);

        return count($lines) === 1;
    }

    /**
     * Does the attribute of this value have a value with the new name already?
     *
     * @param int $valueId
     * @param string $name
     * @return bool
     */
    private function hasValue(int $valueId, string $name): bool
    {
        $payload = ['ids' => [$valueId], 'fields' => ['attribute_id']];
        $rows = $this->odoo->call('product.attribute.value', 'read', $payload);
        $found = $this->odoo->call('product.attribute.value', 'search', [
            'domain' => [['attribute_id', '=', (int)$rows[0]['attribute_id'][0]], ['name', '=', $name]],
            'limit' => 1,
        ]);

        return !empty($found);
    }

    /**
     * Say what differs and how to solve it.
     *
     * @param string $sku
     * @param string $inOdoo
     * @param string $inMagento
     * @return ProductException
     */
    private function createMismatch(string $sku, string $inOdoo, string $inMagento): ProductException
    {
        $message = 'SKU %1 is "%2" in Odoo and "%3" in Magento. Rename the value in Odoo, or clear the Internal'
            . ' Reference of that variant in Odoo, then save the product again.';

        return new ProductException(__($message, $sku, $inOdoo, $inMagento));
    }
}
