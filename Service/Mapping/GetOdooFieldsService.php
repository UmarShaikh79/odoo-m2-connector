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
use MageTips\Odoo\Data\Field\FieldOption;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Mapper\Field\OdooFieldMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Asks Odoo which fields of an entity can be filled, including custom ones.
 *
 * @since 1.0.0
 */
class GetOdooFieldsService
{
    /** Lists of records cannot be filled from one value. */
    private const LIST_TYPES = ['one2many', 'many2many'];

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Field\OdooFieldMapper */
    private $mapper;

    /**
     * @param OdooClient $odoo
     * @param OdooFieldMapper $mapper
     */
    public function __construct(
        OdooClient $odoo,
        OdooFieldMapper $mapper
    ) {
        $this->odoo = $odoo;
        $this->mapper = $mapper;
    }

    /**
     * Get the fields of an entity.
     *
     * @param string $entityType
     * @return FieldOption[]
     * @throws MappingException
     */
    public function execute(string $entityType): array
    {
        $model = MappingInterface::ODOO_MODELS[$entityType] ?? null;
        if (!$model) {
            throw new MappingException(__('Unknown entity "%1"', $entityType));
        }

        $definitions = $this->odoo->call($model, 'fields_get', [
            'attributes' => ['string', 'type', 'readonly', 'required'],
        ]);
        $fields = [];
        foreach ($definitions as $code => $definition) {
            if (!$this->canBeMapped($entityType, $code, $definition)) {
                continue;
            }

            $fields[] = $this->mapper->map($code, $definition);
        }

        return $fields;
    }

    /**
     * Is this a field a mapping may fill?
     *
     * @param string $entityType
     * @param string $code
     * @param array $definition
     * @return bool
     */
    private function canBeMapped(string $entityType, string $code, array $definition): bool
    {
        if (!empty($definition['readonly'])) {
            return false;
        }

        if (in_array($definition['type'] ?? '', self::LIST_TYPES, true)) {
            return false;
        }

        return !in_array($code, MappingInterface::CORE_FIELDS[$entityType], true);
    }
}
