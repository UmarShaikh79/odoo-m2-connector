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

namespace MageTips\Odoo\Test\Unit\Service\Odoo;

use Magento\Framework\Lock\LockManagerInterface;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Odoo\LockService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: LockService.
 */
class LockServiceTest extends TestCase
{
    public function testAStepInsideAStepTakesNoSecondLock(): void
    {
        $manager = $this->createMock(LockManagerInterface::class);
        $manager->expects($this->once())->method('lock')->willReturn(true);
        $manager->expects($this->once())->method('unlock');
        $lock = new LockService($manager);

        $result = $lock->execute('a', static fn () => $lock->execute('b', static fn () => 5));

        $this->assertSame(5, $result);
    }

    public function testTheLockIsReleasedWhenTheStepFails(): void
    {
        $manager = $this->createMock(LockManagerInterface::class);
        $manager->method('lock')->willReturn(true);
        $manager->expects($this->once())->method('unlock');

        $this->expectException(\RuntimeException::class);

        (new LockService($manager))->execute('a', static fn () => throw new \RuntimeException('boom'));
    }

    public function testABusyLockIsTriedAgainLater(): void
    {
        $manager = $this->createStub(LockManagerInterface::class);
        $manager->method('lock')->willReturn(false);

        $this->expectException(TransientException::class);

        (new LockService($manager))->execute('a', static fn () => 1);
    }
}
