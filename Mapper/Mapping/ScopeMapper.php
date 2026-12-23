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

use Magento\Framework\App\RequestInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Mapping\Scope;

/**
 * Reads the store level from the page address.
 *
 * @since 1.0.0
 */
class ScopeMapper
{
    /**
     * Map the request. The store view wins over the website.
     *
     * @param RequestInterface $request
     * @return Scope
     */
    public function map(RequestInterface $request): Scope
    {
        $storeId = (int)$request->getParam('store');
        if ($storeId) {
            return $this->create(MappingInterface::STORE_LEVEL, $storeId);
        }

        $websiteId = (int)$request->getParam('website');
        if ($websiteId) {
            return $this->create(MappingInterface::WEBSITE_LEVEL, $websiteId);
        }

        return $this->create(MappingInterface::DEFAULT_LEVEL, 0);
    }

    /**
     * Build the object.
     *
     * @param string $level
     * @param int $levelId
     * @return Scope
     */
    private function create(string $level, int $levelId): Scope
    {
        $scope = new Scope();
        $scope->setScope($level);
        $scope->setScopeId($levelId);

        return $scope;
    }
}
