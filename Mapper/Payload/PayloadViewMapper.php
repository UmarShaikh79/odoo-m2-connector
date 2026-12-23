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

namespace MageTips\Odoo\Mapper\Payload;

use MageTips\Odoo\Data\PayloadView\Document;
use MageTips\Odoo\Data\PayloadView\Table;
use MageTips\Odoo\Data\PayloadView\Value;

/**
 * Turns a payload into the parts the admin shows: single values and tables.
 *
 * @since 1.0.0
 */
class PayloadViewMapper
{
    private const MASK = '***';

    /** Readable names of fields whose technical name is hard to read. */
    private const LABELS = [
        'product_uom_qty' => 'Quantity',
        'price_unit' => 'Unit price',
        'tax_id' => 'Taxes',
        'tax_ids' => 'Taxes',
    ];

    /** Fields that hold an Odoo tax command. */
    private const TAX_FIELDS = ['tax_id', 'tax_ids'];

    /**
     * Map the payload.
     *
     * @param array $payload
     * @return Document
     */
    public function map(array $payload): Document
    {
        $values = [];
        $tables = [];
        foreach ($payload as $field => $content) {
            $rows = $this->rows($content);
            if (empty($rows)) {
                $values[] = $this->value((string)$field, $content);
                continue;
            }

            $tables[] = $this->table((string)$field, $rows);
        }

        $json = $this->toJson($payload, JSON_PRETTY_PRINT);
        $document = new Document();
        $document->setValues($values);
        $document->setTables($tables);
        $document->setJson($json);

        return $document;
    }

    /**
     * Get the rows of a list of records. Odoo wraps a new record as [0, 0, values].
     *
     * @param mixed $content
     * @return array[] Empty if the content is not such a list
     */
    private function rows(mixed $content): array
    {
        if (!is_array($content)) {
            return [];
        }

        if (!array_is_list($content)) {
            return [];
        }

        $rows = [];
        foreach ($content as $entry) {
            $row = $this->row($entry);
            if (empty($row)) {
                return [];
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Get the values of one record.
     *
     * @param mixed $entry
     * @return array Empty if the entry is not a record
     */
    private function row(mixed $entry): array
    {
        if (!is_array($entry)) {
            return [];
        }

        if (!array_is_list($entry)) {
            return $entry;
        }

        $values = $entry[2] ?? null;
        if (!is_array($values)) {
            return [];
        }

        return array_is_list($values) ? [] : $values;
    }

    /**
     * Build a table. A record without one of the columns gets an empty cell.
     *
     * @param string $field
     * @param array[] $records
     * @return Table
     */
    private function table(string $field, array $records): Table
    {
        $fields = array_keys(array_merge(...$records));
        $rows = [];
        foreach ($records as $record) {
            $cells = [];
            foreach ($fields as $column) {
                $cells[] = $this->value((string)$column, $record[$column] ?? null);
            }
            $rows[] = $cells;
        }

        $title = $this->label($field);
        $columns = array_map(fn ($column): string => $this->label((string)$column), $fields);
        $table = new Table();
        $table->setTitle($title);
        $table->setColumns($columns);
        $table->setRows($rows);

        return $table;
    }

    /**
     * Build one value.
     *
     * @param string $field
     * @param mixed $content
     * @return Value
     */
    private function value(string $field, mixed $content): Value
    {
        $label = $this->label($field);
        $text = $this->text($field, $content);

        $value = new Value();
        $value->setLabel($label);
        $value->setText($text);
        $value->setHidden($content === self::MASK);

        return $value;
    }

    /**
     * Get the readable text of a value.
     *
     * @param string $field
     * @param mixed $content
     * @return string
     */
    private function text(string $field, mixed $content): string
    {
        // Odoo uses false for an empty field.
        if (in_array($content, [null, false, ''], true)) {
            return '—';
        }

        if ($content === true) {
            return (string)__('Yes');
        }

        if (in_array($field, self::TAX_FIELDS, true)) {
            return $this->taxText((array)$content);
        }

        if (is_array($content)) {
            return $this->toJson($content, 0);
        }

        return (string)$content;
    }

    /**
     * Get the tax IDs out of the command [[6, 0, ids]].
     *
     * @param array $command
     * @return string
     */
    private function taxText(array $command): string
    {
        $taxIds = (array)($command[0][2] ?? []);
        if (empty($taxIds)) {
            return (string)__('No tax');
        }

        return implode(', ', $taxIds);
    }

    /**
     * Turn a field name into a title.
     *
     * @param string $field
     * @return string
     */
    private function label(string $field): string
    {
        $label = self::LABELS[$field] ?? ucfirst(str_replace('_', ' ', $field));

        return (string)__($label);
    }

    /**
     * Format as JSON.
     *
     * @param array $data
     * @param int $options
     * @return string
     */
    private function toJson(array $data, int $options): string
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        return (string)json_encode($data, $options | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
