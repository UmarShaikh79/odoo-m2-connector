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

namespace MageTips\Odoo\Test\Unit\Service\Import\OrderSync;

use Magento\Sales\Model\Order;
use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Data\OrderSync\StatusRule;
use MageTips\Odoo\Mapper\OrderSync\DecisionMapper;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Import\OrderSync\DecideChangeService;
use MageTips\Odoo\Service\Import\OrderSync\DetectSituationsService;
use MageTips\Odoo\Service\Import\OrderSync\PlanOrderUpdateService;
use MageTips\Odoo\Service\Import\OrderSync\ReportOrderService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\OrderSyncConfig;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ReportOrderService.
 */
class ReportOrderServiceTest extends TestCase
{
    public static function situations(): array
    {
        return [
            'latest stage' => [['confirmed', 'paid'], 'paid'],
            'cancelled outranks a changed total' => [['cancelled', 'lines_changed'], 'cancelled'],
            'changed total on its own' => [['lines_changed'], 'lines_changed'],
        ];
    }

    #[DataProvider('situations')]
    public function testOnlyOneSituationSetsTheStatus(array $situations, string $leader): void
    {
        $rule = new StatusRule();
        $rule->setAction('update');
        $rule->setStatus('custom');
        $rule->setComment(true);
        $config = $this->createStub(OrderSyncConfig::class);
        $config->method('getRule')->willReturn($rule);
        $detect = $this->createStub(DetectSituationsService::class);
        $detect->method('execute')->willReturn($situations);
        $decision = $this->createStub(Decision::class);
        $decision->method('getResult')->willReturn('apply');
        $decision->method('getReason')->willReturn(__('Fine'));
        $decide = $this->createStub(DecideChangeService::class);
        $decide->method('execute')->willReturn($decision);
        $targets = [];
        $resource = $this->createMock(StatusChangeResource::class);
        $resource->expects($this->once())->method('clearOtherTargets')->with(5, $leader);
        $resource->method('fetchBySituation')->willReturn([]);
        $resource->method('record')->willReturnCallback(function (array $row) use (&$targets): bool {
            $targets[$row['situation']] = $row['target_status'];

            return false;
        });
        $order = $this->createStub(Order::class);
        $order->method('getEntityId')->willReturn(5);

        $plan = new PlanOrderUpdateService(
            $config,
            $decide,
            $this->createStub(ApplyChangeValidator::class),
            $this->createStub(DecisionMapper::class)
        );
        $service = new ReportOrderService(
            $config,
            $detect,
            $plan,
            $resource,
            $this->createStub(StorePayloadService::class),
            $this->createStub(MessageFormatter::class)
        );
        $service->execute($order, $this->createStub(OdooOrderSnapshot::class));

        $this->assertSame([$leader => 'custom'], array_filter($targets));
    }
}
