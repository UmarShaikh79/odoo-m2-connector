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

namespace MageTips\Odoo\Data\Mapping;

use Magento\Framework\Api\AbstractSimpleObject;
use MageTips\Odoo\Api\Data\MappingInterface;

/**
 * The store level being edited.
 *
 * @since 1.0.0
 */
class Scope extends AbstractSimpleObject
{
    private const SCOPE = 'scope';
    private const SCOPE_ID = 'scope_id';

    /**
     * Get the level.
     *
     * @return string|null
     */
    public function getScope(): ?string
    {
        return $this->_get(self::SCOPE);
    }

    /**
     * Set the level.
     *
     * @param string $scope
     * @return void
     */
    public function setScope(string $scope): void
    {
        $this->setData(self::SCOPE, $scope);
    }

    /**
     * Get the website or store ID.
     *
     * @return int|null
     */
    public function getScopeId(): ?int
    {
        return $this->_get(self::SCOPE_ID);
    }

    /**
     * Set the website or store ID.
     *
     * @param int $scopeId
     * @return void
     */
    public function setScopeId(int $scopeId): void
    {
        $this->setData(self::SCOPE_ID, $scopeId);
    }

    /**
     * Was the mapping saved on this level, not inherited from a higher one?
     *
     * @param MappingInterface $mapping
     * @return bool
     */
    public function isLevelOf(MappingInterface $mapping): bool
    {
        if ($mapping->getScope() !== $this->getScope()) {
            return false;
        }

        return $mapping->getScopeId() === $this->getScopeId();
    }
}
