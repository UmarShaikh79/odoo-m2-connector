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

namespace MageTips\Odoo\Mapper\Mapping;

use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\Data\MappingInterfaceFactory;
use MageTips\Odoo\Exception\MappingException;

/**
 * Turns the posted form into a mapping.
 *
 * @since 1.0.0
 */
class MappingRequestMapper
{
    /** @var \MageTips\Odoo\Api\Data\MappingInterfaceFactory */
    private $factory;

    /** @var \MageTips\Odoo\Mapper\Mapping\ValueMapMapper */
    private $valueMapMapper;

    /**
     * @param MappingInterfaceFactory $factory
     * @param ValueMapMapper $valueMapMapper
     */
    public function __construct(
        MappingInterfaceFactory $factory,
        ValueMapMapper $valueMapMapper
    ) {
        $this->factory = $factory;
        $this->valueMapMapper = $valueMapMapper;
    }

    /**
     * Map the form values.
     *
     * The Magento source comes as "type:field" from one dropdown.
     *
     * @param array $post
     * @return MappingInterface
     * @throws MappingException
     */
    public function map(array $post): MappingInterface
    {
        $entityType = (string)($post['entity_type'] ?? '');
        $source = explode(':', (string)($post['source'] ?? ''), 2);
        $valueMap = $this->valueMapMapper->toStorage((string)($post['value_map'] ?? ''));

        $mapping = $this->factory->create();
        $mapping->setEntityId((int)($post['entity_id'] ?? 0) ?: null);
        $mapping->setEntityType($entityType);
        $mapping->setScope((string)($post['scope'] ?? ''));
        $mapping->setScopeId((int)($post['scope_id'] ?? 0));
        $mapping->setDirection(MappingInterface::EXPORT);
        $mapping->setOdooModel(MappingInterface::ODOO_MODELS[$entityType] ?? '');
        $mapping->setOdooField((string)($post['odoo_field'] ?? ''));
        $mapping->setSourceType($source[0]);
        $mapping->setMagentoField(($source[1] ?? '') ?: null);
        $mapping->setConversion((string)($post['conversion'] ?? '') ?: MappingInterface::AS_TEXT);
        $mapping->setValueMap($valueMap);
        $mapping->setDefaultValue($this->optional($post, 'default_value'));
        $mapping->setIsRequired(!empty($post['is_required']));
        $mapping->setSendOn((string)($post['send_on'] ?? '') ?: MappingInterface::SEND_ON_CREATE);
        $mapping->setIsActive(!empty($post['is_active']));

        return $mapping;
    }

    /**
     * Get a text value, or null when the box is empty.
     *
     * @param array $post
     * @param string $key
     * @return string|null
     */
    private function optional(array $post, string $key): ?string
    {
        $value = trim((string)($post[$key] ?? ''));

        return $value === '' ? null : $value;
    }
}
