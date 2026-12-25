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

namespace MageTips\Odoo\Service\Export\Product;

use Magento\Catalog\Model\Product;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Mapper\Product\CategoryPathMapper;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\System\Config;

/**
 * Gets the Odoo category of a new product, and creates it under "Magento" if needed.
 *
 * @since 1.0.0
 */
class GetCategoryValuesService
{
    /** All categories of the shop are kept under this one, away from the accounting categories of Odoo. */
    private const PARENT_NAME = 'Magento';

    /** @var Config */
    private $config;

    /** @var CategoryPathMapper */
    private $pathMapper;

    /** @var LockService */
    private $lock;

    /** @var OdooClient */
    private $odoo;

    /**
     * @param Config $config
     * @param CategoryPathMapper $pathMapper
     * @param LockService $lock
     * @param OdooClient $odoo
     */
    public function __construct(
        Config $config,
        CategoryPathMapper $pathMapper,
        LockService $lock,
        OdooClient $odoo
    ) {
        $this->config = $config;
        $this->pathMapper = $pathMapper;
        $this->lock = $lock;
        $this->odoo = $odoo;
    }

    /**
     * Get the values to add. Only for new products: a category can decide the accounts Odoo books on.
     *
     * @param Product $product
     * @return array Empty if categories are not sent or the product has none
     */
    public function execute(Product $product): array
    {
        if (!$this->config->isCategoryExportEnabled()) {
            return [];
        }

        $names = $this->pathMapper->map($product)->getNames();
        if (!$names) {
            return [];
        }

        $categoryId = $this->getId(self::PARENT_NAME, 0);
        foreach ($names as $name) {
            $categoryId = $this->getId($name, $categoryId);
        }

        return ['categ_id' => $categoryId];
    }

    /**
     * Find or create one category.
     *
     * @param string $name
     * @param int $parentId 0 for a top category
     * @return int
     */
    private function getId(string $name, int $parentId): int
    {
        return $this->find($name, $parentId)
            ?: $this->lock->execute(LockService::SHARED, fn () => $this->find($name, $parentId)
                ?: $this->create($name, $parentId));
    }

    /**
     * Find one category.
     *
     * @param string $name
     * @param int $parentId 0 for a top category
     * @return int 0 if there is none
     */
    private function find(string $name, int $parentId): int
    {
        $found = $this->odoo->call('product.category', 'search', [
            'domain' => [['name', '=', $name], ['parent_id', '=', $parentId ?: false]],
            'limit' => 1,
        ]);

        return (int)($found[0] ?? 0);
    }

    /**
     * Create one category.
     *
     * @param string $name
     * @param int $parentId 0 for a top category
     * @return int
     */
    private function create(string $name, int $parentId): int
    {
        $created = $this->odoo->call('product.category', 'create', [
            'vals_list' => [['name' => $name, 'parent_id' => $parentId ?: false]],
        ]);

        return (int)$created[0];
    }
}
