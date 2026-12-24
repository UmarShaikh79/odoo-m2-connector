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

namespace MageTips\Odoo\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Observer\PublishOrder;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Service\Export\Queue\QueueOrderService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\OrderExportValidator;
use MageTips\Odoo\Validator\PublishOrderValidator;
use MageTips\Odoo\Validator\StoppedOrderValidator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: PublishOrder.
 */
class PublishOrderTest extends TestCase
{
    private function order(int $id, string $email = 'a@example.test'): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getEntityId')->willReturn($id);
        $order->method('getIncrementId')->willReturn('00000000' . $id);
        $order->method('getCustomerEmail')->willReturn($email);
        $order->method('getItems')->willReturn([$this->createStub(OrderItemInterface::class)]);
        return $order;
    }

    private function observer(array $data): Observer
    {
        return new Observer(['event' => new Event($data)]);
    }

    private function subject(OrderQueueService $log, OrderExportPublisher $publisher): PublishOrder
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $logger = $this->createStub(LoggerInterface::class);
        $formatter = new MessageFormatter(new Placeholder());
        $queueOrder = new QueueOrderService($log, $publisher, $logger, new OrderExportValidator(), $formatter);

        return new PublishOrder(new PublishOrderValidator($config, new StoppedOrderValidator()), $queueOrder, $logger);
    }

    public function testDatabaseErrorDoesNotReachCheckout(): void
    {
        $log = $this->createStub(OrderQueueService::class);
        $log->method('register')->willThrowException(new \RuntimeException('db gone'));
        $publisher = $this->createMock(OrderExportPublisher::class);
        $publisher->expects($this->never())->method('publish');

        $this->subject($log, $publisher)->execute($this->observer(['order' => $this->order(1)]));
    }

    public function testEveryMultishippingOrderIsQueued(): void
    {
        $log = $this->createStub(OrderQueueService::class);
        $log->method('register')->willReturn(true);
        $publisher = $this->createMock(OrderExportPublisher::class);
        $publisher->expects($this->exactly(2))->method('publish');

        $this->subject($log, $publisher)->execute($this->observer(['orders' => [$this->order(1), $this->order(2)]]));
    }

    public function testInvalidOrderIsLoggedButNotPublished(): void
    {
        $log = $this->createMock(OrderQueueService::class);
        $log->method('register')->willReturn(true);
        $log->expects($this->once())->method('markDead');
        $publisher = $this->createMock(OrderExportPublisher::class);
        $publisher->expects($this->never())->method('publish');

        $this->subject($log, $publisher)->execute($this->observer(['order' => $this->order(1, '')]));
    }
}
