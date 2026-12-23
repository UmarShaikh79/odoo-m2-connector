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

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Model\Order;
use MageTips\Odoo\Exception\OrderCancelException;
use MageTips\Odoo\Observer\CancelOrder;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Service\Export\Order\CancelOrderService;
use MageTips\Odoo\Service\Export\Payment\CancelPaymentService;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\CancelOrderValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: Cancel.
 */
class CancelTest extends TestCase
{
    #[DataProvider('states')]
    public function testOnlyCancelledOrdersAreQueued(string $state, int $publishes): void
    {
        $order = $this->createStub(Order::class);
        $order->method('getState')->willReturn($state);
        $order->method('getEntityId')->willReturn(7);
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $log = $this->createStub(OrderQueueService::class);
        $log->method('requestCancel')->willReturn(true);
        $publisher = $this->createMock(OrderExportPublisher::class);
        $publisher->expects($this->exactly($publishes))->method('publish');

        $validator = new CancelOrderValidator($config);
        $logger = $this->createStub(LoggerInterface::class);
        (new CancelOrder($validator, $log, $publisher, $logger))
            ->execute(new Observer(['event' => new Event(['order' => $order])]));
    }

    public static function states(): array
    {
        return ['cancelled' => [Order::STATE_CANCELED, 1], 'new' => [Order::STATE_NEW, 0]];
    }

    public function testDeliveredOrderIsNotCancelled(): void
    {
        $methods = [];
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(function (string $model, string $method) use (&$methods): array {
            $methods[] = $method;
            return $model === 'sale.order' ? [['id' => 1, 'name' => 'S1', 'picking_ids' => [4]]] : [4];
        });
        try {
            (new CancelOrderService(
                $odoo,
                $this->createStub(StorePayloadService::class),
                $this->createStub(CancelPaymentService::class)
            ))->execute('000000001');
            $this->fail('expected an exception');
        } catch (OrderCancelException $e) {
            $this->assertNotContains('action_cancel', $methods);
        }
    }
}
