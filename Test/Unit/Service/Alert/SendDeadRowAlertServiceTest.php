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

namespace MageTips\Odoo\Test\Unit\Service\Alert;

use Magento\Framework\FlagManager;
use Magento\Framework\Validator\EmailAddress;
use MageTips\Odoo\Data\Alert\Digest;
use MageTips\Odoo\Exception\AlertException;
use MageTips\Odoo\Model\ResourceModel\DeadRowResource;
use MageTips\Odoo\Service\Alert\CollectDeadRowsService;
use MageTips\Odoo\Service\Alert\SendAlertEmailService;
use MageTips\Odoo\Service\Alert\SendDeadRowAlertService;
use MageTips\Odoo\System\AlertConfig;
use MageTips\Odoo\Validator\AlertRecipientValidator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: SendDeadRowAlertService.
 */
class SendDeadRowAlertServiceTest extends TestCase
{
    private const NOW = '2026-12-24 12:00:00';

    /** @var array<string, string> */
    private array $flags = [];

    /** @var array<int, string[]> Recipients of each email */
    private array $sent = [];

    public function testNothingHappensWhileDisabled(): void
    {
        $this->assertSame(0, $this->service(false, 3)->execute());
        $this->assertSame([], $this->sent);
        $this->assertSame([], $this->flags);
    }

    public function testDisablingDropsTheMarkers(): void
    {
        $this->flags = [
            SendDeadRowAlertService::SINCE_FLAG => '2026-12-01 00:00:00',
            SendDeadRowAlertService::SENT_FLAG => '2026-12-01 00:00:00',
        ];

        $this->service(false, 3)->execute();

        $this->assertSame([], $this->flags);
    }

    public function testFirstRunOnlyRemembersTheTime(): void
    {
        $this->assertSame(0, $this->service(true, 3)->execute());
        $this->assertSame([], $this->sent);
        $this->assertSame(self::NOW, $this->flags[SendDeadRowAlertService::SINCE_FLAG]);
    }

    public function testNewFailuresAreEmailedToValidAddresses(): void
    {
        $this->flags[SendDeadRowAlertService::SINCE_FLAG] = '2026-12-24 11:00:00';

        $this->assertSame(3, $this->service(true, 3)->execute());
        $this->assertSame([['shop@example.com']], $this->sent);
        $this->assertSame(self::NOW, $this->flags[SendDeadRowAlertService::SINCE_FLAG]);
        $this->assertSame(self::NOW, $this->flags[SendDeadRowAlertService::SENT_FLAG]);
    }

    public function testNoSecondEmailWithinTheInterval(): void
    {
        $this->flags = [
            SendDeadRowAlertService::SINCE_FLAG => '2026-12-24 11:30:00',
            SendDeadRowAlertService::SENT_FLAG => '2026-12-24 11:30:00',
        ];

        $this->assertSame(0, $this->service(true, 3)->execute());
        $this->assertSame([], $this->sent);
        $this->assertSame('2026-12-24 11:30:00', $this->flags[SendDeadRowAlertService::SINCE_FLAG]);
    }

    public function testNoEmailWithoutFailures(): void
    {
        $this->flags[SendDeadRowAlertService::SINCE_FLAG] = '2026-12-24 11:00:00';

        $this->assertSame(0, $this->service(true, 0)->execute());
        $this->assertSame([], $this->sent);
    }

    public function testFailedSendKeepsTheRowsForTheNextRun(): void
    {
        $this->flags[SendDeadRowAlertService::SINCE_FLAG] = '2026-12-24 11:00:00';
        $service = $this->service(true, 3, true);

        try {
            $service->execute();
            $this->fail('expected an AlertException');
        } catch (AlertException) {
            $this->assertSame('2026-12-24 11:00:00', $this->flags[SendDeadRowAlertService::SINCE_FLAG]);
        }
    }

    private function service(bool $enabled, int $total, bool $mailFails = false): SendDeadRowAlertService
    {
        $config = $this->createStub(AlertConfig::class);
        $config->method('isEnabled')->willReturn($enabled);
        $config->method('getRecipients')->willReturn(['shop@example.com', 'not-an-address']);
        $config->method('getQueues')->willReturn(['orders']);
        $config->method('getIntervalMinutes')->willReturn(60);

        $flags = $this->createStub(FlagManager::class);
        $flags->method('getFlagData')->willReturnCallback(fn (string $code) => $this->flags[$code] ?? null);
        $flags->method('saveFlag')->willReturnCallback(function (string $code, $value): bool {
            $this->flags[$code] = $value;
            return true;
        });
        $flags->method('deleteFlag')->willReturnCallback(function (string $code): bool {
            unset($this->flags[$code]);
            return true;
        });

        $resource = $this->createStub(DeadRowResource::class);
        $resource->method('now')->willReturn(self::NOW);

        $digest = new Digest();
        $digest->setTotal($total);
        $collect = $this->createStub(CollectDeadRowsService::class);
        $collect->method('execute')->willReturn($digest);

        $email = $this->createStub(SendAlertEmailService::class);
        $email->method('execute')->willReturnCallback(function (array $recipients) use ($mailFails): void {
            if ($mailFails) {
                throw new AlertException(__('down'));
            }

            $this->sent[] = $recipients;
        });

        return new SendDeadRowAlertService(
            $config,
            $flags,
            $resource,
            new AlertRecipientValidator(new EmailAddress()),
            $collect,
            $email,
            $this->createStub(LoggerInterface::class)
        );
    }
}
