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

namespace MageTips\Odoo\Test\Unit\Validator;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\System\Config;
use MageTips\Odoo\Validator\PublishOrderValidator;
use MageTips\Odoo\Validator\StoppedOrderValidator;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: PublishOrderValidator.
 */
class PublishOrderValidatorTest extends TestCase
{
    public function testSavedOrderIsValidWhenTheExportIsEnabled(): void
    {
        $this->assertTrue($this->validator(true)->isValid($this->order(7)));
    }

    public function testMissingUnsavedAndDisabledAreRejected(): void
    {
        $this->assertFalse($this->validator(true)->isValid(null));
        $this->assertFalse($this->validator(true)->isValid($this->order(0)));
        $this->assertFalse($this->validator(false)->isValid($this->order(7)));
    }

    public function testSelectedStatusesLimitWhatIsExportedAtPlacement(): void
    {
        $validator = $this->validator(true, ['processing']);

        $this->assertTrue($validator->isValid($this->order(7, 'processing')));
        $this->assertFalse($validator->isValid($this->order(7, 'pending')));
    }

    private function validator(bool $enabled, array $statuses = []): PublishOrderValidator
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $config->method('getExportStatuses')->willReturn($statuses);

        return new PublishOrderValidator($config, new StoppedOrderValidator());
    }

    public function testCancelledOrderIsNotSent(): void
    {
        $order = $this->order(7);
        $order->method('getState')->willReturn('canceled');

        $this->assertFalse($this->validator(true)->isValid($order));
    }

    private function order(int $id, string $status = 'pending'): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getEntityId')->willReturn($id);
        $order->method('getStatus')->willReturn($status);

        return $order;
    }
}
