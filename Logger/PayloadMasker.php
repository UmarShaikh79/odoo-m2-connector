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

namespace MageTips\Odoo\Logger;

/**
 * Hides personal data before a payload is written to the debug log.
 *
 * It works the safe way round: every text is hidden unless its field is known to hold no personal data,
 * so a field added later cannot leak by being forgotten. Numbers (IDs, quantities, prices) stay readable.
 *
 * @since 1.0.0
 */
class PayloadMasker
{
    private const MASK = '***';

    /** Operators of an Odoo search condition. */
    private const OPERATORS = ['=', '!=', 'in', 'not in', 'like', 'ilike', '=like', '=ilike', '<', '<=', '>', '>='];

    /** Fields whose text is not personal data. */
    private const SAFE_FIELDS = [
        'client_order_ref', 'default_code', 'state', 'write_date', 'fields', 'order', 'type',
        'picking_type_code', 'type_tax_use',
        'memo', 'date', 'payment_type', 'partner_type', 'payment_reference', 'amount_type', 'location_id.usage',
        'code', 'sku', 'picking', 'order_ref',
        'inventory_quantity', 'quantity', 'complete_name', 'inventory_mode', 'applied_on', 'compute_price',
        'date_start', 'date_end', 'detailed_type', 'currency_id',
    ];

    /** Models where "name" is a document number or product name, not a person. */
    private const SAFE_NAME_MODELS = [
        'sale.order', 'stock.picking', 'product.product', 'account.tax', 'product.pricelist',
        'product.template', 'product.attribute', 'product.attribute.value',
        'product.category',
    ];

    /**
     * Get a copy of the data that is safe to log.
     *
     * @param string $model Odoo model the data belongs to
     * @param mixed $data Request payload or decoded response
     * @return mixed
     */
    public function mask(string $model, mixed $data): mixed
    {
        return $this->walk($model, $data, '');
    }

    /**
     * Mask one value, knowing which field it belongs to.
     *
     * @param string $model
     * @param mixed $value
     * @param string $field
     * @return mixed
     */
    private function walk(string $model, mixed $value, string $field): mixed
    {
        if (is_string($value)) {
            return $this->isSafe($model, $field) ? $value : self::MASK;
        }
        if (!is_array($value)) {
            return $value;
        }
        // A search condition such as ['email', '=', 'jane@example.com'] names its field in the first element.
        if ($this->isCondition($value)) {
            return [$value[0], $value[1], $this->walk($model, $value[2], $value[0])];
        }
        $masked = [];
        foreach ($value as $key => $item) {
            $masked[$key] = $this->walk($model, $item, is_string($key) ? $key : $field);
        }
        return $masked;
    }

    /**
     * Can text of this field be logged as it is?
     *
     * @param string $model
     * @param string $field
     * @return bool
     */
    private function isSafe(string $model, string $field): bool
    {
        if (in_array($field, self::SAFE_FIELDS, true)) {
            return true;
        }

        // Before Odoo 18 a payment keeps the order number in "ref". Elsewhere "ref" can be personal.
        if ($field === 'ref') {
            return $model === 'account.payment';
        }

        if ($field !== 'name') {
            return false;
        }

        return in_array($model, self::SAFE_NAME_MODELS, true);
    }

    /**
     * Is this a search condition such as ['email', '=', 'jane@example.com']?
     *
     * @param array $value
     * @return bool
     */
    private function isCondition(array $value): bool
    {
        if (!array_is_list($value)) {
            return false;
        }

        if (count($value) !== 3) {
            return false;
        }

        if (!is_string($value[0])) {
            return false;
        }

        return in_array($value[1], self::OPERATORS, true);
    }
}
