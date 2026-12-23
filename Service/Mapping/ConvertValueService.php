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

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Exception\MappingException;

/**
 * Turns a Magento value into what Odoo expects.
 *
 * @since 1.0.0
 */
class ConvertValueService
{
    /**
     * Apply the value map, the fallback and the conversion.
     *
     * @param MappingInterface $mapping
     * @param mixed $value
     * @return mixed Null when there is nothing to send
     * @throws MappingException
     */
    public function execute(MappingInterface $mapping, $value)
    {
        $text = $this->toText($value);
        if ($text === '') {
            $text = (string)$mapping->getDefaultValue();
        }

        if ($text === '') {
            return null;
        }

        $map = json_decode((string)$mapping->getValueMap(), true);
        $text = (string)($map[$text] ?? $text);

        return $this->convert($mapping, $text);
    }

    /**
     * Write any simple value as text.
     *
     * @param mixed $value
     * @return string
     */
    private function toText($value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return implode(', ', array_filter($value, 'is_scalar'));
        }

        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * Convert the text to the chosen type.
     *
     * @param MappingInterface $mapping
     * @param string $text
     * @return mixed
     * @throws MappingException
     */
    private function convert(MappingInterface $mapping, string $text)
    {
        switch ($mapping->getConversion()) {
            case MappingInterface::AS_INTEGER:
                return (int)$this->toNumber($mapping, $text);
            case MappingInterface::AS_DECIMAL:
                return (float)$this->toNumber($mapping, $text);
            case MappingInterface::AS_BOOLEAN:
                return !in_array(strtolower($text), ['0', 'no', 'false'], true);
            case MappingInterface::AS_DATE:
                return $this->toDate($mapping, $text, 'Y-m-d');
            case MappingInterface::AS_DATETIME:
                return $this->toDate($mapping, $text, 'Y-m-d H:i:s');
            default:
                return $text;
        }
    }

    /**
     * Refuse text that is not a number, instead of sending zero.
     *
     * @param MappingInterface $mapping
     * @param string $text
     * @return string
     * @throws MappingException
     */
    private function toNumber(MappingInterface $mapping, string $text): string
    {
        if (is_numeric($text)) {
            return $text;
        }

        throw new MappingException(__('"%1" is not a number (field %2)', $text, $mapping->getOdooField()));
    }

    /**
     * Format a date.
     *
     * @param MappingInterface $mapping
     * @param string $text
     * @param string $format
     * @return string
     * @throws MappingException
     */
    private function toDate(MappingInterface $mapping, string $text, string $format): string
    {
        $date = date_create($text);
        if ($date) {
            return $date->format($format);
        }

        throw new MappingException(__('"%1" is not a date (field %2)', $text, $mapping->getOdooField()));
    }
}
