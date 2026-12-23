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

namespace MageTips\Odoo\Test\Integration\Service;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Service\Export\Order\ReplayOrderService;
use MageTips\Odoo\Service\Export\Order\RequeueOrderService;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;
use MageTips\Odoo\Test\Integration\Fake\FakeOrderExportPublisher;

/**
 * Order queue and log repository against the real table.
 */
#[DbIsolation(true)]
class OrderQueueTest extends AbstractOdooTestCase
{
    public function testOrderIsRegisteredAndClaimedOnlyOnce(): void
    {
        $queue = $this->objectManager->create(OrderQueueService::class);

        $this->assertTrue($queue->register(501, 'IT-501'));
        $this->assertFalse($queue->register(501, 'IT-501'));
        $this->assertTrue($queue->claim(501));
        $this->assertFalse($queue->claim(501));
        $this->assertSame(1, $this->repository()->getByOrderId(501)->getAttempts());
    }

    public function testDueRetryIsPublishedAgain(): void
    {
        $queue = $this->objectManager->create(OrderQueueService::class);
        $queue->register(502, 'IT-502');
        $queue->markRetry(502, 1, 'down', 3600);
        $requeue = $this->objectManager->create(RequeueOrderService::class);
        $this->assertSame(0, $requeue->execute());

        $queue->markRetry(502, 1, 'down', -60);

        $this->assertSame(1, $requeue->execute());
        $this->assertSame([502], $this->orderPublisher->getPublished());
    }

    public function testDeadOrderCanBeReplayed(): void
    {
        $queue = $this->objectManager->create(OrderQueueService::class);
        $queue->register(503, 'IT-503');
        $queue->markDead(503, 3, 'broken');

        $order = $this->repository()->getByIncrementId('IT-503');
        $this->assertTrue($this->objectManager->create(ReplayOrderService::class)->replay($order));

        $this->assertSame(MessageLogInterface::PENDING, $this->repository()->getByOrderId(503)->getStatus());
        $this->assertSame([503], $this->orderPublisher->getPublished());
    }

    public function testUnknownOrderIsReported(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->getByOrderId(999999);
    }

    public function testAbandonedAndUnpublishedOrdersAreDueButFreshOnesAreNot(): void
    {
        $queue = $this->objectManager->create(OrderQueueService::class);
        $queue->register(504, 'IT-504');
        $queue->register(505, 'IT-505');
        $queue->register(506, 'IT-506');
        $queue->claim(505);
        $this->assertSame([], $queue->getDue());

        $this->backdate(504);
        $this->backdate(505);

        $numbers = [];
        foreach ($queue->getDue() as $order) {
            $numbers[] = $order->getIncrementId();
        }

        $this->assertSame(['IT-504', 'IT-505'], $numbers);
    }

    public function testCancellationDuringAnExportMakesTheOrderPendingAgain(): void
    {
        $queue = $this->objectManager->create(OrderQueueService::class);
        $queue->register(507, 'IT-507');
        $queue->claim(507);

        $this->assertTrue($queue->requestCancel(507));
        $this->assertFalse($queue->requestCancel(507));
        $queue->markSuccess(507, 900, 1);

        $order = $this->repository()->getByOrderId(507);
        $this->assertSame(MessageLogInterface::PENDING, $order->getStatus());
        $this->assertSame(900, $order->getOdooOrderId());
    }

    public function testResentOrdersAreNotSentAgainWhileTheyWait(): void
    {
        $queue = $this->objectManager->create(OrderQueueService::class);
        $queue->register(508, 'IT-508');
        $queue->register(509, 'IT-509');
        $queue->claim(509);
        $queue->markRetry(509, 1, 'down', -60);
        $this->backdate(508);
        $publisher = new FakeOrderExportPublisher();
        $requeue = $this->objectManager->create(RequeueOrderService::class, ['publisher' => $publisher]);

        $this->assertSame(2, $requeue->execute());
        $this->assertSame(0, $requeue->execute());
        $this->assertSame(MessageLogInterface::PENDING, $this->repository()->getByOrderId(509)->getStatus());
        $this->assertTrue($queue->claim(509));
    }

    private function backdate(int $orderId): void
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('magetips_odoo_message_log'),
            ['updated_at' => gmdate('Y-m-d H:i:s', time() - 3600)],
            ['order_id = ?' => $orderId]
        );
    }

    private function repository(): MessageLogRepositoryInterface
    {
        return $this->objectManager->create(MessageLogRepositoryInterface::class);
    }
}
