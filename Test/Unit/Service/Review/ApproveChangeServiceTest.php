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
use MageTips\Odoo\Data\OrderSync\StatusRule;
use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Queue\Publisher\OrderStatusPublisher;
use MageTips\Odoo\Service\Import\OrderSync\LoadOrderService;
use MageTips\Odoo\Service\Review\ApproveChangeService;
use MageTips\Odoo\System\OrderSyncConfig;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ApproveChangeService.
 */
class ApproveChangeServiceTest extends TestCase
{
    public static function refusals(): array
    {
        return [
            'report only rule' => ['report', null, true],
            'order on hold or closed' => ['update', 'The order is closed in Magento', true],
            'not waiting to be written' => ['update', null, false],
        ];
    }

    #[DataProvider('refusals')]
    public function testChangeIsNotPublished(string $action, ?string $problem, bool $open): void
    {
        $rule = new StatusRule();
        $rule->setAction($action);
        $config = $this->createStub(OrderSyncConfig::class);
        $config->method('isEnabled')->willReturn(true);
        $config->method('getRule')->willReturn($rule);
        $resource = $this->createStub(StatusChangeResource::class);
        $resource->method('fetchById')->willReturn(['order_id' => 5, 'situation' => 'paid']);
        $resource->method('review')->willReturn($open);
        $loadOrder = $this->createStub(LoadOrderService::class);
        $loadOrder->method('execute')->willReturn($this->createStub(Order::class));
        $validator = $this->createStub(ApplyChangeValidator::class);
        $validator->method('validate')->willReturn($problem ? __($problem) : null);
        $publisher = $this->createMock(OrderStatusPublisher::class);
        $publisher->expects($this->never())->method('publish');

        $this->expectException(OrderSyncException::class);

        (new ApproveChangeService($config, $resource, $loadOrder, $validator, $publisher))->execute(7, 'jane');
    }
}
