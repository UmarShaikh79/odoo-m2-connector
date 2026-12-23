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

namespace MageTips\Odoo\Test\Unit\Queue\Consumer;

use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Mapper\Inventory\StockChangeMapper;
use MageTips\Odoo\Queue\Consumer\StockImportConsumer;
use MageTips\Odoo\Service\Import\Inventory\UpdateStockService;
use MageTips\Odoo\Validator\StockMessageValidator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: StockImportConsumer.
 */
class StockImportConsumerTest extends TestCase
{
    public function testValidMessageReachesTheService(): void
    {
        $service = $this->createMock(UpdateStockService::class);
        $service->expects($this->once())->method('execute');

        $this->consumer($service)->process('{"sku":"A","qty":0,"write_date":"2026-01-01 00:00:00"}');
    }

    public function testBrokenMessageIsDropped(): void
    {
        $service = $this->createMock(UpdateStockService::class);
        $service->expects($this->never())->method('execute');

        $this->consumer($service)->process('{"sku":"A"}');
    }

    private function consumer(UpdateStockService $service): StockImportConsumer
    {
        return new StockImportConsumer(
            new Json(),
            new StockMessageValidator(),
            new StockChangeMapper(),
            $service,
            $this->createStub(LoggerInterface::class)
        );
    }
}
