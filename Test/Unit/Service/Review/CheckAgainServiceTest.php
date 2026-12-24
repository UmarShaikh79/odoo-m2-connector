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

namespace MageTips\Odoo\Test\Unit\Service\Review;

use Magento\Sales\Model\Order;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Import\OrderSync\LoadOrderService;
use MageTips\Odoo\Service\Import\OrderSync\PublishQueuedChangesService;
use MageTips\Odoo\Service\Import\OrderSync\ReadOdooOrdersService;
use MageTips\Odoo\Service\Import\OrderSync\ReportOrderService;
use MageTips\Odoo\Service\Review\CheckAgainService;
use MageTips\Odoo\System\OrderSyncConfig;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: CheckAgainService.
 */
class CheckAgainServiceTest extends TestCase
{
    public function testOneBrokenOrderDoesNotStopTheOthers(): void
    {
        $resource = $this->createStub(StatusChangeResource::class);
        $resource->method('fetchById')->willReturnCallback(
            fn (int $id): array => ['entity_id' => $id, 'order_id' => $id, 'odoo_order_id' => $id, 'result' => 'hold']
        );
        $report = $this->createMock(ReportOrderService::class);
        $report->expects($this->exactly(2))->method('execute')->willReturnOnConsecutiveCalls(
            $this->throwException(new \RuntimeException('broken')),
            1
        );

        $this->assertSame(1, $this->createService($resource, $report)->execute([1, 2]));
    }

    public function testChangeThatIsNotHeldIsRefused(): void
    {
        $resource = $this->createStub(StatusChangeResource::class);
        $resource->method('fetchById')->willReturn(['result' => 'dismissed']);
        $report = $this->createMock(ReportOrderService::class);
        $report->expects($this->never())->method('execute');

        $this->expectException(OrderSyncException::class);

        $this->createService($resource, $report)->execute([1]);
    }

    private function createService(StatusChangeResource $resource, ReportOrderService $report): CheckAgainService
    {
        $config = $this->createStub(OrderSyncConfig::class);
        $config->method('isEnabled')->willReturn(true);
        $snapshots = [];
        foreach ([1, 2] as $odooId) {
            $snapshot = $this->createStub(OdooOrderSnapshot::class);
            $snapshot->method('getOdooOrderId')->willReturn($odooId);
            $snapshots[] = $snapshot;
        }
        $read = $this->createStub(ReadOdooOrdersService::class);
        $read->method('execute')->willReturn($snapshots);
        $load = $this->createStub(LoadOrderService::class);
        $load->method('execute')->willReturn($this->createStub(Order::class));

        return new CheckAgainService(
            $config,
            $resource,
            $read,
            $load,
            $report,
            $this->createStub(PublishQueuedChangesService::class),
            $this->createStub(LoggerInterface::class)
        );
    }
}
