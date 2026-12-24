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

use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Import\OrderSync\ApplyChangeService;
use MageTips\Odoo\Service\Import\OrderSync\LoadOrderService;
use MageTips\Odoo\Service\Import\OrderSync\WriteOrderUpdateService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\OrderSyncConfig;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: ApplyChangeService.
 */
class ApplyChangeServiceTest extends TestCase
{
    public static function rows(): array
    {
        return [
            'saved before' => [['applied_at' => '2026-01-01 10:00:00', 'attempts' => 2], 'done'],
            'stopped every time' => [['applied_at' => null, 'attempts' => 4], 'failed'],
        ];
    }

    #[DataProvider('rows')]
    public function testOrderIsNotWrittenAgain(array $row, string $state): void
    {
        $config = $this->createStub(OrderSyncConfig::class);
        $config->method('isEnabled')->willReturn(true);
        $resource = $this->createMock(StatusChangeResource::class);
        $resource->method('claim')->willReturn(true);
        $resource->method('fetchById')->willReturn($row + ['increment_id' => '100']);
        $resource->expects($this->once())->method('updateById')->with(
            7,
            $this->callback(fn (array $values): bool => $values['apply_state'] === $state)
        );
        $write = $this->createMock(WriteOrderUpdateService::class);
        $write->expects($this->never())->method('execute');

        $service = new ApplyChangeService(
            $config,
            $resource,
            $this->createStub(LoadOrderService::class),
            $this->createStub(ApplyChangeValidator::class),
            $write,
            $this->createStub(MessageFormatter::class),
            $this->createStub(LoggerInterface::class)
        );
        $service->execute(7);
    }
}
