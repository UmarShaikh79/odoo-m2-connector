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

use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable;

/**
 * Finds the configurable product a child is exported with.
 *
 * @since 1.0.0
 */
class FindParentService
{
    /** @var Configurable */
    private $configurable;

    /**
     * @param Configurable $configurable
     */
    public function __construct(
        Configurable $configurable
    ) {
        $this->configurable = $configurable;
    }

    /**
     * A child of several configurable products belongs to the oldest one.
     *
     * @param int $childId
     * @return int 0 if the product is no child
     */
    public function execute(int $childId): int
    {
        $parentIds = array_map('intval', $this->configurable->getParentIdsByChild($childId));

        return $parentIds ? min($parentIds) : 0;
    }
}
