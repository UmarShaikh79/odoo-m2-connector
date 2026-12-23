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
use MageTips\Odoo\Queue\Consumer\OrderExportConsumer;
use MageTips\Odoo\Service\Export\Order\ProcessOrderExportService;
use MageTips\Odoo\Validator\OrderMessageValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: OrderExportConsumer.
 */
class OrderExportConsumerTest extends TestCase
{
    public function testOrderOfTheMessageIsProcessed(): void
    {
        $service = $this->createMock(ProcessOrderExportService::class);
        $service->expects($this->once())->method('execute')->with(7);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');

        $this->consumer($service, $logger)->process('{"order_id":7}');
    }

    #[DataProvider('brokenMessages')]
    public function testMessageWithoutOrderIsLoggedAndDropped(string $message): void
    {
        $service = $this->createMock(ProcessOrderExportService::class);
        $service->expects($this->never())->method('execute');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->consumer($service, $logger)->process($message);
    }

    public static function brokenMessages(): array
    {
        return ['no id' => ['{}'], 'zero id' => ['{"order_id":0}']];
    }

    private function consumer(ProcessOrderExportService $service, LoggerInterface $logger): OrderExportConsumer
    {
        return new OrderExportConsumer(new Json(), new OrderMessageValidator(), $service, $logger);
    }
}
