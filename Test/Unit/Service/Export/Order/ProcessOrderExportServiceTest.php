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

namespace MageTips\Odoo\Test\Unit\Service\Export\Order;

use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Data\MessageLog;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Export\History\AddOrderNoteService;
use MageTips\Odoo\Service\Export\Order\CancelOrderService;
use MageTips\Odoo\Service\Export\Order\ExportOrderService;
use MageTips\Odoo\Service\Export\Order\HandleExportFailureService;
use MageTips\Odoo\Service\Export\Order\ProcessOrderExportService;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use MageTips\Odoo\Validator\StoppedOrderValidator;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: ProcessOrderExportService.
 */
class ProcessOrderExportServiceTest extends TestCase
{
    /** @var \Magento\Sales\Api\Data\OrderInterface&\PHPUnit\Framework\MockObject\Stub */
    private $order;

    /**
     * @var OrderQueueService&\PHPUnit\Framework\MockObject\MockObject
     */
    private $log;
    /**
     * @var MessageLogRepositoryInterface&\PHPUnit\Framework\MockObject\Stub
     */
    private $repository;
    /**
     * @var ExportOrderService&\PHPUnit\Framework\MockObject\MockObject
     */
    private $exporter;
    /**
     * @var CancelOrderService&\PHPUnit\Framework\MockObject\MockObject
     */
    private $canceller;
    /**
     * @var MessageFormatter
     */
    private MessageFormatter $message;

    /**
     * @var AddOrderNoteService&\PHPUnit\Framework\MockObject\MockObject
     */
    private $addNote;

    /**
     * @var ProcessOrderExportService
     */
    private ProcessOrderExportService $service;

    protected function setUp(): void
    {
        $this->log = $this->createMock(OrderQueueService::class);
        $this->addNote = $this->createMock(AddOrderNoteService::class);
        $this->repository = $this->createStub(MessageLogRepositoryInterface::class);
        $this->exporter = $this->createMock(ExportOrderService::class);
        $this->canceller = $this->createMock(CancelOrderService::class);
        $config = $this->createStub(Config::class);
        $config->method('getRetryDelays')->willReturn([60, 300]);
        $orders = $this->createStub(OrderRepositoryInterface::class);
        $this->order = $this->createStub(OrderInterface::class);
        $orders->method('get')->willReturn($this->order);
        $this->message = new MessageFormatter(new Placeholder());
        $logger = $this->createStub(LoggerInterface::class);
        $this->service = new ProcessOrderExportService(
            $this->log,
            $this->repository,
            $this->exporter,
            $this->canceller,
            $orders,
            $config,
            new HandleExportFailureService($this->log, $logger, $this->message, $this->addNote),
            $logger,
            $this->message,
            $this->addNote,
            new StoppedOrderValidator()
        );
    }

    private function claimed(int $attempts): void
    {
        $this->log->method('claim')->willReturn(true);
        $this->repository->method('getByOrderId')->willReturn($this->record(['attempts' => $attempts]));
    }

    public function testDoesNothingWhenAnotherConsumerHasTheOrder(): void
    {
        $this->log->method('claim')->willReturn(false);
        $this->exporter->expects($this->never())->method('execute');
        $this->service->execute(7);
    }

    public function testClosedOrderIsNotSent(): void
    {
        $this->claimed(1);
        $this->order->method('getState')->willReturn('closed');
        $this->exporter->expects($this->never())->method('execute');
        $this->canceller->expects($this->once())->method('execute');
        $this->log->expects($this->once())->method('markCancelled')->with(7, 1);

        $this->service->execute(7);
    }

    public function testOrderCancelledWithoutTheObserverIsNotSent(): void
    {
        $this->claimed(1);
        $this->order->method('getState')->willReturn('canceled');
        $this->exporter->expects($this->never())->method('execute');
        $this->canceller->expects($this->once())->method('execute');

        $this->service->execute(7);
    }

    public function testSuccessIsRecorded(): void
    {
        $this->claimed(1);
        $this->exporter->method('execute')->willReturn(55);
        $this->log->expects($this->once())->method('markSuccess')->with(7, 55, 1);
        $this->addNote->expects($this->once())->method('execute')->with(
            7,
            $this->callback(static fn ($note): bool => (string)$note === 'Exported to Odoo (ID 55)')
        );
        $this->service->execute(7);
    }

    public function testTransientErrorIsRetriedWithTheNextDelay(): void
    {
        $this->claimed(2);
        $this->exporter->method('execute')->willThrowException(new TransientException(__('down')));
        $this->log->expects($this->once())->method('markRetry')->with(7, 2, $this->message->encode(__('down')), 300);
        $this->service->execute(7);
    }

    public function testOrderGoesDeadAfterTheLastRetry(): void
    {
        $this->claimed(3);
        $this->exporter->method('execute')->willThrowException(new TransientException(__('down')));
        $this->log->expects($this->once())->method('markDead');
        $this->service->execute(7);
    }

    public function testPermanentErrorGoesDeadAtOnce(): void
    {
        $this->claimed(1);
        $this->exporter->method('execute')->willThrowException(new PermanentException(__('Unknown SKU')));
        $this->log->expects($this->once())->method('markDead')->with(7, 1, $this->message->encode(__('Unknown SKU')));
        $this->service->execute(7);
    }

    public function testPhpErrorIsRecordedAndNotThrown(): void
    {
        $this->claimed(1);
        $this->exporter->method('execute')->willThrowException(new \TypeError('boom'));
        $this->log->expects($this->once())->method('markDead')
            ->with(7, 1, $this->message->encode(__('Unexpected: %1', 'boom')));
        $this->service->execute(7);
    }

    public function testRepeatedCrashesDoNotLoopForEver(): void
    {
        $this->claimed(4);
        $this->exporter->expects($this->never())->method('execute');
        $this->log->expects($this->once())->method('markDead');
        $this->service->execute(7);
    }

    public function testCancelledOrderIsCancelledNotExported(): void
    {
        $this->log->method('claim')->willReturn(true);
        $this->repository->method('getByOrderId')->willReturn(
            $this->record(['attempts' => 1, 'cancel_requested' => 1])
        );
        $this->exporter->expects($this->never())->method('execute');
        $this->canceller->expects($this->once())->method('execute')->with('000000007');
        $this->log->expects($this->once())->method('markCancelled')->with(7, 1);
        $this->service->execute(7);
    }

    public function testFailedCancelIsRetriedThenGivenUp(): void
    {
        $this->log->method('claim')->willReturn(true);
        $this->repository->method('getByOrderId')->willReturnOnConsecutiveCalls(
            $this->record(['attempts' => 1, 'cancel_requested' => 1]),
            $this->record(['attempts' => 3, 'cancel_requested' => 1])
        );
        $this->canceller->method('execute')->willThrowException(new TransientException(__('down')));
        $this->log->expects($this->once())->method('markRetry')->with(7, 1, $this->message->encode(__('down')), 60);
        $this->log->expects($this->once())->method('markDead')
            ->with(7, 3, $this->message->encode(__('Cancel gave up after retries: %1', __('down'))));
        $this->service->execute(7);
        $this->service->execute(7);
    }

    private function record(array $values): MessageLog
    {
        return new MessageLog($values + ['order_id' => 7, 'increment_id' => '000000007']);
    }
}
