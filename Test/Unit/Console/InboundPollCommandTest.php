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

namespace MageTips\Odoo\Test\Unit\Console;

use MageTips\Odoo\Console\InboundPollCommand;
use MageTips\Odoo\Data\Import\PollResult;
use MageTips\Odoo\Service\Import\Inventory\PollStockService;
use MageTips\Odoo\Service\Import\Shipment\PollShipmentsService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Unit tests: InboundPollCommand.
 */
class InboundPollCommandTest extends TestCase
{
    public function testUnknownKindFailsWithoutPolling(): void
    {
        $stock = $this->createMock(PollStockService::class);
        $stock->expects($this->never())->method('execute');
        $shipments = $this->createMock(PollShipmentsService::class);
        $shipments->expects($this->never())->method('execute');
        $tester = $this->tester($stock, $shipments);

        $this->assertSame(Command::FAILURE, $tester->execute(['--kind' => 'stok']));
        $this->assertStringContainsString('Unknown kind "stok"', $tester->getDisplay());
    }

    public function testOnlyTheRequestedKindIsPolled(): void
    {
        $stock = $this->createMock(PollStockService::class);
        $result = new PollResult(['published' => 2, 'unchanged' => 1]);
        $stock->expects($this->once())->method('execute')->willReturn($result);
        $shipments = $this->createMock(PollShipmentsService::class);
        $shipments->expects($this->never())->method('execute');
        $tester = $this->tester($stock, $shipments);

        $this->assertSame(Command::SUCCESS, $tester->execute(['--kind' => 'stock']));
        $this->assertStringContainsString('stock: 2 published, 1 unchanged', $tester->getDisplay());
    }

    private function tester(PollStockService $stock, PollShipmentsService $shipments): CommandTester
    {
        return new CommandTester(
            new InboundPollCommand(
                $stock,
                $shipments,
                $this->createStub(LoggerInterface::class),
                $this->createStub(Config::class)
            )
        );
    }
}
