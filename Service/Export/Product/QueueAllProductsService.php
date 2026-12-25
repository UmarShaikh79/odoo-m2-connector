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

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use MageTips\Odoo\Service\Export\Queue\QueueProductService;
use MageTips\Odoo\Validator\ProductExportValidator;

/**
 * Queues many products at once, for the first load.
 *
 * @since 1.0.0
 */
class QueueAllProductsService
{
    private const BATCH = 1000;

    /** @var ProductExportValidator */
    private $validator;

    /** @var CollectionFactory */
    private $collectionFactory;

    /** @var QueueProductService */
    private $queueProduct;

    /**
     * @param CollectionFactory $collectionFactory
     * @param QueueProductService $queueProduct
     * @param ProductExportValidator $validator
     */
    public function __construct(
        CollectionFactory $collectionFactory,
        QueueProductService $queueProduct,
        ProductExportValidator $validator
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->queueProduct = $queueProduct;
        $this->validator = $validator;
    }

    /**
     * Queue simple and virtual products.
     *
     * @param string[] $skus Only these; all if empty
     * @return int Number queued
     */
    public function execute(array $skus = []): int
    {
        $count = 0;
        $lastId = 0;
        do {
            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter('type_id', ['in' => $this->validator->getTypes()]);
            $collection->addFieldToFilter('entity_id', ['gt' => $lastId]);
            if ($skus) {
                $collection->addFieldToFilter('sku', ['in' => $skus]);
            }

            $collection->setOrder('entity_id', 'ASC')->setPageSize(self::BATCH);
            foreach ($collection as $product) {
                $lastId = (int)$product->getId();
                $this->queueProduct->execute($lastId, (string)$product->getSku());
                $count++;
            }
        } while ($collection->count() === self::BATCH);

        return $count;
    }
}
