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

use Magento\Catalog\Model\Product;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds the Odoo product template of a configurable product.
 *
 * @since 1.0.0
 */
class FindTemplateService
{
    /** @var OdooClient */
    private $odoo;

    /** @var FindParentService */
    private $findParent;

    /** @var ProductQueueRepositoryInterface */
    private $queue;

    /**
     * @param OdooClient $odoo
     * @param FindParentService $findParent
     * @param ProductQueueRepositoryInterface $queue
     */
    public function __construct(
        OdooClient $odoo,
        FindParentService $findParent,
        ProductQueueRepositoryInterface $queue
    ) {
        $this->odoo = $odoo;
        $this->findParent = $findParent;
        $this->queue = $queue;
    }

    /**
     * The saved template, or the one a child of this product already is a variant of.
     *
     * @param Product $parent
     * @param Configurable $configurable
     * @param array $found Odoo variants by SKU
     * @return int 0 if there is none yet
     */
    public function execute(Product $parent, Configurable $configurable, array $found): int
    {
        $parentId = (int)$parent->getId();
        $saved = (int)$this->queue->getByProductId($parentId)->getOdooTemplateId();
        if ($saved && $this->isSameProduct($saved, $parent, $configurable, $found)) {
            return $saved;
        }

        foreach ($configurable->getVariants() as $variant) {
            $child = $variant->getProduct();
            $row = $found[(string)$child->getSku()] ?? null;
            if (empty($row['product_template_attribute_value_ids'])) {
                continue;
            }

            // A child of several configurable products belongs to the first one only.
            if ($this->findParent->execute((int)$child->getId()) === $parentId) {
                return (int)$row['product_tmpl_id'][0];
            }
        }

        return 0;
    }

    /**
     * A saved ID can point at an unrelated product once the Odoo database is replaced.
     *
     * The template must have the same attributes, and either a child's SKU or the name of the product.
     *
     * @param int $templateId
     * @param Product $parent
     * @param Configurable $configurable
     * @param array $found Odoo variants by SKU
     * @return bool
     */
    private function isSameProduct(int $templateId, Product $parent, Configurable $configurable, array $found): bool
    {
        if (!$this->hasAttributes($templateId, $configurable->getAttributeLabels())) {
            return false;
        }

        foreach ($found as $row) {
            if ((int)$row['product_tmpl_id'][0] === $templateId) {
                return true;
            }
        }

        $domain = [['id', '=', $templateId], ['name', '=', (string)$parent->getName()]];

        return !empty($this->odoo->call('product.template', 'search', ['domain' => $domain]));
    }

    /**
     * Does the template have exactly these attributes?
     *
     * @param int $templateId
     * @param string[] $labels
     * @return bool
     */
    private function hasAttributes(int $templateId, array $labels): bool
    {
        $lines = $this->odoo->call('product.template.attribute.line', 'search_read', [
            'domain' => [['product_tmpl_id', '=', $templateId]],
            'fields' => ['attribute_id'],
        ]);
        $names = array_map(
            static fn (array $line) => str_replace(' (Magento)', '', (string)$line['attribute_id'][1]),
            $lines
        );
        sort($names);
        sort($labels);

        return $names === $labels;
    }
}
