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

namespace MageTips\Odoo\Service\Import\Inventory;

use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use MageTips\Odoo\System\Config;

/**
 * Writes a quantity to the inventory source used for Odoo stock.
 *
 * @since 1.0.0
 */
class SaveSourceItemService
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory */
    private $sourceItemFactory;

    /** @var \Magento\InventoryApi\Api\SourceItemsSaveInterface */
    private $sourceItemsSave;

    /**
     * @param Config $config
     * @param SourceItemInterfaceFactory $sourceItemFactory
     * @param SourceItemsSaveInterface $sourceItemsSave
     */
    public function __construct(
        Config $config,
        SourceItemInterfaceFactory $sourceItemFactory,
        SourceItemsSaveInterface $sourceItemsSave
    ) {
        $this->config = $config;
        $this->sourceItemFactory = $sourceItemFactory;
        $this->sourceItemsSave = $sourceItemsSave;
    }

    /**
     * Save the quantity of one SKU.
     *
     * @param string $sku
     * @param float $quantity
     * @return void
     */
    public function execute(string $sku, float $quantity): void
    {
        // The inventory setters return nothing, so they cannot be chained.
        $item = $this->sourceItemFactory->create();
        $item->setSourceCode($this->config->getSourceCode());
        $item->setSku($sku);
        $item->setQuantity($quantity);
        $item->setStatus($quantity > 0 ? 1 : 0);

        $this->sourceItemsSave->execute([$item]);
    }
}
