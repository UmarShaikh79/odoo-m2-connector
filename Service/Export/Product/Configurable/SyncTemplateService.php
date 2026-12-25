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
use Magento\Catalog\Model\Product\Type;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Data\Product\Configurable;
use MageTips\Odoo\Data\Product\OdooAttribute;
use MageTips\Odoo\Mapper\Product\ProductPayloadMapper;
use MageTips\Odoo\Service\Export\Price\GetListPriceService;
use MageTips\Odoo\Service\Export\Product\GetCategoryValuesService;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\Validator\ConfigurableExportValidator;

/**
 * Creates or updates the Odoo product template of a configurable product.
 *
 * @since 1.0.0
 */
class SyncTemplateService
{
    /** @var GetCategoryValuesService */
    private $getCategoryValues;

    /** @var OdooClient */
    private $odoo;

    /** @var ProductPayloadMapper */
    private $payloadMapper;

    /** @var ApplyMappingsService */
    private $applyMappings;

    /** @var GetListPriceService */
    private $getListPrice;

    /** @var ConfigurableExportValidator */
    private $validator;

    /** @var ProductQueueRepositoryInterface */
    private $queue;

    /** @var StorePayloadService */
    private $storePayload;

    /**
     * @param OdooClient $odoo
     * @param GetCategoryValuesService $getCategoryValues
     * @param ProductPayloadMapper $payloadMapper
     * @param ApplyMappingsService $applyMappings
     * @param GetListPriceService $getListPrice
     * @param ConfigurableExportValidator $validator
     * @param ProductQueueRepositoryInterface $queue
     * @param StorePayloadService $storePayload
     */
    public function __construct(
        OdooClient $odoo,
        GetCategoryValuesService $getCategoryValues,
        ProductPayloadMapper $payloadMapper,
        ApplyMappingsService $applyMappings,
        GetListPriceService $getListPrice,
        ConfigurableExportValidator $validator,
        ProductQueueRepositoryInterface $queue,
        StorePayloadService $storePayload
    ) {
        $this->odoo = $odoo;
        $this->getCategoryValues = $getCategoryValues;
        $this->payloadMapper = $payloadMapper;
        $this->applyMappings = $applyMappings;
        $this->getListPrice = $getListPrice;
        $this->validator = $validator;
        $this->queue = $queue;
        $this->storePayload = $storePayload;
    }

    /**
     * Write the template.
     *
     * @param Product $parent
     * @param Configurable $configurable
     * @param OdooAttribute[] $attributes
     * @param int $templateId 0 to create one
     * @return int product.template ID
     */
    public function execute(Product $parent, Configurable $configurable, array $attributes, int $templateId): int
    {
        if (!$templateId) {
            return $this->create($parent, $configurable, $attributes);
        }

        $this->addValues($parent, $attributes, $templateId);
        $values = $this->getValues($parent, $configurable, false);
        $this->store($parent, $values);
        $this->odoo->call('product.template', 'write', ['ids' => [$templateId], 'vals' => $values]);
        $this->queue->saveOdooTemplateId((int)$parent->getId(), $templateId);

        return $templateId;
    }

    /**
     * Create the product.
     *
     * @param Product $parent
     * @param Configurable $configurable
     * @param OdooAttribute[] $attributes
     * @return int
     */
    private function create(Product $parent, Configurable $configurable, array $attributes): int
    {
        $lines = [];
        foreach ($attributes as $attribute) {
            $lines[] = [0, 0, [
                'attribute_id' => $attribute->getAttributeId(),
                'value_ids' => [[6, 0, array_values($attribute->getValueIds())]],
            ]];
        }

        $values = $this->getValues($parent, $configurable, true)
            + $this->payloadMapper->mapStockType($this->isStocked($configurable))
            + ['attribute_line_ids' => $lines]
            + $this->getCategoryValues->execute($parent);
        $this->store($parent, $values);
        $created = $this->odoo->call('product.template', 'create', ['vals_list' => [$values]]);
        $templateId = (int)$created[0];
        // Saved at once, so that a retry does not create a second product.
        $this->queue->saveOdooTemplateId((int)$parent->getId(), $templateId);

        return $templateId;
    }

    /**
     * Add the values of new variants to the attribute lines. Values are never removed.
     *
     * @param Product $parent
     * @param OdooAttribute[] $attributes
     * @param int $templateId
     * @return void
     */
    private function addValues(Product $parent, array $attributes, int $templateId): void
    {
        $lines = $this->odoo->call('product.template.attribute.line', 'search_read', [
            'domain' => [['product_tmpl_id', '=', $templateId]],
            'fields' => ['attribute_id', 'value_ids'],
        ]);
        $this->validator->assertSameAttributes($lines, $attributes, (string)$parent->getSku());
        foreach ($lines as $line) {
            $this->addLineValues($line, $attributes);
        }
    }

    /**
     * Add the missing values of one attribute line.
     *
     * @param array $line
     * @param OdooAttribute[] $attributes
     * @return void
     */
    private function addLineValues(array $line, array $attributes): void
    {
        foreach ($attributes as $attribute) {
            if ($attribute->getAttributeId() !== (int)$line['attribute_id'][0]) {
                continue;
            }

            $missing = array_values(array_diff($attribute->getValueIds(), $line['value_ids']));
            if (!$missing) {
                continue;
            }

            $this->odoo->call('product.template.attribute.line', 'write', [
                'ids' => [(int)$line['id']],
                'vals' => ['value_ids' => array_map(static fn (int $id) => [4, $id], $missing)],
            ]);
        }
    }

    /**
     * The sales price is the lowest one of the variants; each variant's own price is in the pricelists.
     *
     * @param Product $parent
     * @param Configurable $configurable
     * @param bool $isNew
     * @return array
     */
    private function getValues(Product $parent, Configurable $configurable, bool $isNew): array
    {
        $cheapest = null;
        foreach ($configurable->getVariants() as $variant) {
            $child = $variant->getProduct();
            if ($cheapest === null || (float)$child->getPrice() < (float)$cheapest->getPrice()) {
                $cheapest = $child;
            }
        }

        $values = ['name' => (string)$parent->getName()];
        $price = $cheapest ? $this->getListPrice->execute($cheapest) : null;
        if ($price !== null) {
            $values['list_price'] = $price;
        }

        $mapped = $this->applyMappings->executeForProduct($parent, $isNew);

        return $values + $this->payloadMapper->mapTemplate($mapped);
    }

    /**
     * Is any child a stocked product?
     *
     * @param Configurable $configurable
     * @return bool
     */
    private function isStocked(Configurable $configurable): bool
    {
        foreach ($configurable->getVariants() as $variant) {
            if ($variant->getProduct()->getTypeId() === Type::TYPE_SIMPLE) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keep the payload for the admin.
     *
     * @param Product $parent
     * @param array $values
     * @return void
     */
    private function store(Product $parent, array $values): void
    {
        $sku = (string)$parent->getSku();
        $this->storePayload->execute('export', 'product', $sku, 'product.template', $values);
    }
}
