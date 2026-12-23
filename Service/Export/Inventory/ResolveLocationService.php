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

namespace MageTips\Odoo\Service\Export\Inventory;

use MageTips\Odoo\Exception\InventoryException;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;

/**
 * Finds the Odoo location whose stock is set.
 *
 * @since 1.0.0
 */
class ResolveLocationService
{
    /** @var OdooClient */
    private $odoo;

    /** @var Config */
    private $config;

    /**
     * @param OdooClient $odoo
     * @param Config $config
     */
    public function __construct(
        OdooClient $odoo,
        Config $config
    ) {
        $this->odoo = $odoo;
        $this->config = $config;
    }

    /**
     * Get the location ID.
     *
     * @return int
     * @throws InventoryException
     */
    public function execute(): int
    {
        $name = $this->config->getOdooLocation();
        if ($name === '') {
            return $this->getMainLocation();
        }

        $ids = $this->odoo->call('stock.location', 'search', [
            'domain' => [['complete_name', '=', $name], ['usage', '=', 'internal']],
            'limit' => 1,
        ]);
        if (empty($ids)) {
            throw new InventoryException(__('Odoo has no internal stock location named %1', $name));
        }

        return (int)$ids[0];
    }

    /**
     * Get the stock location of the first warehouse.
     *
     * @return int
     * @throws InventoryException
     */
    private function getMainLocation(): int
    {
        $warehouses = $this->odoo->call('stock.warehouse', 'search_read', [
            'domain' => [],
            'fields' => ['lot_stock_id'],
            'limit' => 1,
        ]);
        if (empty($warehouses)) {
            throw new InventoryException(__('Odoo has no warehouse'));
        }

        return (int)$warehouses[0]['lot_stock_id'][0];
    }
}
