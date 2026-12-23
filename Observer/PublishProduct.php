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

namespace MageTips\Odoo\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use MageTips\Odoo\Service\Export\Queue\QueueProductService;
use MageTips\Odoo\Validator\ProductExportValidator;
use Psr\Log\LoggerInterface;

/**
 * Queues a saved product.
 *
 * @since 1.0.0
 */
class PublishProduct implements ObserverInterface
{
    /** @var ProductExportValidator */
    private $validator;

    /** @var QueueProductService */
    private $queueProduct;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param ProductExportValidator $validator
     * @param QueueProductService $queueProduct
     * @param LoggerInterface $logger
     */
    public function __construct(
        ProductExportValidator $validator,
        QueueProductService $queueProduct,
        LoggerInterface $logger
    ) {
        $this->validator = $validator;
        $this->queueProduct = $queueProduct;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $product = $observer->getEvent()->getData('product');
        if (!$this->validator->isExportable($product)) {
            return;
        }

        try {
            $this->queueProduct->execute((int)$product->getId(), (string)$product->getSku());
        } catch (\Throwable $e) {
            // The product is saved already: a queue problem must not look like a failed save.
            $this->logger->error('product not queued: ' . $e->getMessage(), ['sku' => $product->getSku()]);
        }
    }
}
