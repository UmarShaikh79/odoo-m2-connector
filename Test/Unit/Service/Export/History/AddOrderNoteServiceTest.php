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

namespace MageTips\Odoo\Test\Unit\Service\Export\History;

use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\OrderStatusHistoryRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Status\History;
use MageTips\Odoo\Service\Export\History\AddOrderNoteService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AddOrderNoteServiceTest extends TestCase
{
    public function testNoteIsSavedForAdminsOnly(): void
    {
        $history = $this->createMock(History::class);
        $history->expects($this->once())->method('setComment')->with('Exported');
        $history->expects($this->once())->method('setIsVisibleOnFront')->with(0);
        $history->expects($this->once())->method('setIsCustomerNotified')->with(0);
        $histories = $this->createMock(OrderStatusHistoryRepositoryInterface::class);
        $histories->expects($this->once())->method('save')->with($history);

        $this->service($history, $histories, $this->createStub(LoggerInterface::class))->execute(7, __('Exported'));
    }

    public function testFailureIsOnlyLogged(): void
    {
        $histories = $this->createStub(OrderStatusHistoryRepositoryInterface::class);
        $histories->method('save')->willThrowException(new \RuntimeException('no database'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        $this->service($this->createStub(History::class), $histories, $logger)->execute(7, __('Exported'));
    }

    private function service(
        History $history,
        OrderStatusHistoryRepositoryInterface $histories,
        LoggerInterface $logger
    ): AddOrderNoteService {
        $orders = $this->createStub(OrderRepositoryInterface::class);
        $orders->method('get')->willReturn($this->createStub(Order::class));
        $factory = $this->createStub(OrderStatusHistoryInterfaceFactory::class);
        $factory->method('create')->willReturn($history);

        return new AddOrderNoteService($orders, $histories, $factory, $logger);
    }
}
