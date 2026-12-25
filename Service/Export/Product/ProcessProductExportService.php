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

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Phrase;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface as Queue;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\ProductExportValidator;
use Psr\Log\LoggerInterface;

/**
 * Takes a product from the queue, exports it with its prices and records the result.
 *
 * @since 1.0.0
 */
class ProcessProductExportService
{
    private const STALE_MINUTES = 10;

    /** @var Queue */
    private $queue;

    /** @var ProductRepositoryInterface */
    private $productRepository;

    /** @var ProductExportValidator */
    private $validator;

    /** @var RouteProductExportService */
    private $routeExport;

    /** @var Config */
    private $config;

    /** @var MessageFormatter */
    private $formatter;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param Queue $queue
     * @param ProductRepositoryInterface $productRepository
     * @param ProductExportValidator $validator
     * @param RouteProductExportService $routeExport
     * @param Config $config
     * @param MessageFormatter $formatter
     * @param LoggerInterface $logger
     */
    public function __construct(
        Queue $queue,
        ProductRepositoryInterface $productRepository,
        ProductExportValidator $validator,
        RouteProductExportService $routeExport,
        Config $config,
        MessageFormatter $formatter,
        LoggerInterface $logger
    ) {
        $this->queue = $queue;
        $this->productRepository = $productRepository;
        $this->validator = $validator;
        $this->routeExport = $routeExport;
        $this->config = $config;
        $this->formatter = $formatter;
        $this->logger = $logger;
    }

    /**
     * Process one product.
     *
     * @param int $productId
     * @return void
     */
    public function execute(int $productId): void
    {
        // Done, parked, not due yet, or another consumer has it.
        if (!$this->queue->claim($productId, self::STALE_MINUTES)) {
            return;
        }

        try {
            $note = $this->export($productId);
        } catch (TransientException $e) {
            $this->retry($productId, $e);
            return;
        } catch (PermanentException $e) {
            $this->park($productId, $e);
            return;
        } catch (\Throwable $e) {
            $this->park($productId, __('Unexpected: %1', $e->getMessage()));
            return;
        }

        $this->queue->finish($productId, Queue::SUCCESS, $note ? $this->formatter->encode($note) : null);
    }

    /**
     * Export the product.
     *
     * @param int $productId
     * @return Phrase|null A note to keep with the result
     */
    private function export(int $productId): ?Phrase
    {
        // Store 0: the product itself carries the values of the default level.
        $product = $this->productRepository->getById($productId, false, 0, true);
        if (!$this->validator->isExportable($product)) {
            return null;
        }

        return $this->routeExport->execute($product);
    }

    /**
     * Try again later, until the retry delays are used up.
     *
     * @param int $productId
     * @param TransientException $error
     * @return void
     */
    private function retry(int $productId, TransientException $error): void
    {
        $attempts = (int)$this->queue->getByProductId($productId)->getAttempts();
        $delays = $this->config->getRetryDelays();
        if ($attempts > count($delays)) {
            $this->park($productId, __('Gave up after retries: %1', $error->getMessage()));
            return;
        }

        $this->logger->warning('Temporary error, will retry: ' . $this->formatter->english($error), [
            'product_id' => $productId,
            'attempt' => $attempts,
        ]);
        $message = $this->formatter->encode($error);
        $this->queue->finish($productId, Queue::RETRY, $message, $delays[$attempts - 1]);
    }

    /**
     * Stop until the product is saved or exported again.
     *
     * @param int $productId
     * @param mixed $reason Exception or phrase
     * @return void
     */
    private function park(int $productId, mixed $reason): void
    {
        $this->logger->error('Product not exported: ' . $this->formatter->english($reason), [
            'product_id' => $productId,
        ]);
        $this->queue->finish($productId, Queue::DEAD, $this->formatter->encode($reason));
    }
}
