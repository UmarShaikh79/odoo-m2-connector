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

namespace MageTips\Odoo\Mapper\Product;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\Product;
use MageTips\Odoo\Data\Product\CategoryPath;
use MageTips\Odoo\Data\Product\CategoryPathFactory;

/**
 * Picks the category of a product that goes to Odoo, which allows one only.
 *
 * @since 1.0.0
 */
class CategoryPathMapper
{
    /** @var CategoryRepositoryInterface */
    private $categoryRepository;

    /** @var CategoryPathFactory */
    private $pathFactory;

    /**
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CategoryPathFactory $pathFactory
     */
    public function __construct(
        CategoryRepositoryInterface $categoryRepository,
        CategoryPathFactory $pathFactory
    ) {
        $this->categoryRepository = $categoryRepository;
        $this->pathFactory = $pathFactory;
    }

    /**
     * Take the deepest category; of two on the same level, the one with the lower ID.
     *
     * The root category of a store is left out, so the names start with the first menu level.
     *
     * @param Product $product
     * @return CategoryPath Without names if the product is in no category
     */
    public function map(Product $product): CategoryPath
    {
        $deepest = $this->getDeepest(array_map('intval', (array)$product->getCategoryIds()));
        $names = [];
        $pathIds = $deepest ? array_slice(explode('/', (string)$deepest->getPath()), 2) : [];
        foreach ($pathIds as $categoryId) {
            $names[] = (string)$this->categoryRepository->get((int)$categoryId, 0)->getName();
        }

        $path = $this->pathFactory->create();
        $path->setNames($names);

        return $path;
    }

    /**
     * Get the deepest of the categories.
     *
     * @param int[] $categoryIds
     * @return CategoryInterface|null
     */
    private function getDeepest(array $categoryIds): ?CategoryInterface
    {
        sort($categoryIds);
        $deepest = null;
        foreach ($categoryIds as $categoryId) {
            $category = $this->categoryRepository->get($categoryId, 0);
            if ($deepest === null || $category->getLevel() > $deepest->getLevel()) {
                $deepest = $category;
            }
        }

        return $deepest;
    }
}
