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

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Data\Product\ConfigurableFactory;
use MageTips\Odoo\Data\Product\Variant;
use MageTips\Odoo\Data\Product\VariantFactory;
use Psr\Log\LoggerInterface;

/**
 * Turns a configurable product into its attributes and variants.
 *
 * @since 1.0.0
 */
class ConfigurableMapper
{
    /** @var ProductRepositoryInterface */
    private $productRepository;

    /** @var ConfigurableFactory */
    private $configurableFactory;

    /** @var VariantFactory */
    private $variantFactory;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param ProductRepositoryInterface $productRepository
     * @param ConfigurableFactory $configurableFactory
     * @param VariantFactory $variantFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        ProductRepositoryInterface $productRepository,
        ConfigurableFactory $configurableFactory,
        VariantFactory $variantFactory,
        LoggerInterface $logger
    ) {
        $this->productRepository = $productRepository;
        $this->configurableFactory = $configurableFactory;
        $this->variantFactory = $variantFactory;
        $this->logger = $logger;
    }

    /**
     * Read the attributes and children, with the values of the default level.
     *
     * @param Product $parent
     * @return Configurable
     */
    public function map(Product $parent): Configurable
    {
        $labels = $this->getAttributeLabels($parent);
        $variants = [];
        $childIds = $parent->getTypeInstance()->getChildrenIds($parent->getId());
        foreach (array_merge([], ...array_values($childIds)) as $childId) {
            $child = $this->productRepository->getById((int)$childId, false, 0, true);
            $options = $this->getOptions($child, $labels);
            if (count($options) !== count($labels)) {
                $this->logger->warning('variant left out, an attribute has no value', ['sku' => $child->getSku()]);
                continue;
            }

            $variant = $this->variantFactory->create();
            $variant->setProduct($child);
            $variant->setOptions($options);
            // Two children with the same options can only be one Odoo variant; the first one wins.
            $variants += [(string)json_encode($options) => $variant];
        }

        $configurable = $this->configurableFactory->create();
        $configurable->setAttributeLabels(array_values($labels));
        $configurable->setVariants(array_values($variants));

        return $configurable;
    }

    /**
     * Get the labels of the configurable attributes.
     *
     * @param Product $parent
     * @return string[] Labels by attribute code
     */
    private function getAttributeLabels(Product $parent): array
    {
        $labels = [];
        foreach ($parent->getTypeInstance()->getConfigurableAttributes($parent) as $attribute) {
            $productAttribute = $attribute->getProductAttribute();
            $labels[$productAttribute->getAttributeCode()] = (string)$productAttribute->getFrontendLabel();
        }

        return $labels;
    }

    /**
     * Get the option labels a child has.
     *
     * @param Product $child
     * @param string[] $labels Labels by attribute code
     * @return string[] Option labels by attribute label
     */
    private function getOptions(Product $child, array $labels): array
    {
        $options = [];
        foreach ($labels as $code => $label) {
            $option = $child->getResource()->getAttribute($code)->getSource()->getOptionText($child->getData($code));
            if ((string)$option !== '') {
                $options[$label] = (string)$option;
            }
        }

        return $options;
    }
}
