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

namespace MageTips\Odoo\Test\Unit\Cron;

use MageTips\Odoo\Cron\PollInbound;
use MageTips\Odoo\Service\Import\Inventory\PollStockService;
use MageTips\Odoo\Service\Import\Shipment\PollShipmentsService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: PollInbound.
 */
class PollInboundTest extends TestCase
{
    public function testFailingStockPollDoesNotStopShipments(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isStockImportEnabled')->willReturn(true);
        $config->method('isShipmentImportEnabled')->willReturn(true);
        $stock = $this->createStub(PollStockService::class);
        $stock->method('execute')->willThrowException(new \RuntimeException('down'));
        $shipments = $this->createMock(PollShipmentsService::class);
        $shipments->expects($this->once())->method('execute');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        (new PollInbound($config, $stock, $shipments, $logger))->execute();
    }
}
