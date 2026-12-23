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

namespace MageTips\Odoo\Test\Unit\Service\Export\Product;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use MageTips\Odoo\Api\ProductQueueRepositoryInterface;
use MageTips\Odoo\Data\ProductQueue;
use MageTips\Odoo\Exception\OdooUnavailableException;
use MageTips\Odoo\Exception\ProductException;
use MageTips\Odoo\Service\Export\Price\ExportPricesService;
use MageTips\Odoo\Service\Export\Product\ExportProductService;
use MageTips\Odoo\Service\Export\Product\ProcessProductExportService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\ProductExportValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: ProcessProductExportService.
 */
class ProcessProductExportServiceTest extends TestCase
{
    #[DataProvider('results')]
    public function testResultIsRecorded(?\Throwable $error, int $attempts, string $status): void
    {
        $queue = $this->createMock(ProductQueueRepositoryInterface::class);
        $queue->method('claim')->willReturn(true);
        $queue->method('getByProductId')->willReturn(new ProductQueue(['attempts' => $attempts]));
        $queue->expects($this->once())->method('finish')->with(7, $status);
        $export = $this->createStub(ExportProductService::class);
        if ($error) {
            $export->method('execute')->willThrowException($error);
        }

        $this->service($queue, $export)->execute(7);
    }

    public static function results(): array
    {
        return [
            'exported' => [null, 1, 'success'],
            'Odoo down' => [new OdooUnavailableException(__('down')), 1, 'retry'],
            'gave up' => [new OdooUnavailableException(__('down')), 2, 'dead'],
            'needs a person' => [new ProductException(__('no')), 1, 'dead'],
            'bug' => [new \RuntimeException('boom'), 1, 'dead'],
        ];
    }

    public function testRowOfAnotherConsumerIsLeftAlone(): void
    {
        $queue = $this->createMock(ProductQueueRepositoryInterface::class);
        $queue->method('claim')->willReturn(false);
        $queue->expects($this->never())->method('finish');

        $this->service($queue, $this->createStub(ExportProductService::class))->execute(7);
    }

    private function service(
        ProductQueueRepositoryInterface $queue,
        ExportProductService $export
    ): ProcessProductExportService {
        $products = $this->createStub(ProductRepositoryInterface::class);
        $products->method('getById')->willReturn($this->createStub(Product::class));
        $validator = $this->createStub(ProductExportValidator::class);
        $validator->method('isExportable')->willReturn(true);
        $config = $this->createStub(Config::class);
        $config->method('getRetryDelays')->willReturn([60]);

        return new ProcessProductExportService(
            $queue,
            $products,
            $validator,
            $export,
            $this->createStub(ExportPricesService::class),
            $config,
            $this->createStub(MessageFormatter::class),
            $this->createStub(LoggerInterface::class)
        );
    }
}
