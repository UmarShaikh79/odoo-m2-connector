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

namespace MageTips\Odoo\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Reads the columns of the order tables, including those added by other modules.
 *
 * @since 1.0.0
 */
class OrderColumnResource
{
    /** @var \Magento\Framework\App\ResourceConnection */
    private $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Get the columns and their database types.
     *
     * @param string $tableName sales_order, sales_order_address or sales_order_item
     * @return array<string, string>
     */
    public function getColumns(string $tableName = 'sales_order'): array
    {
        $connection = $this->resource->getConnection('sales');
        $table = $this->resource->getTableName($tableName, 'sales');
        $columns = [];
        foreach ($connection->describeTable($table) as $name => $definition) {
            $columns[$name] = (string)$definition['DATA_TYPE'];
        }

        return $columns;
    }
}
