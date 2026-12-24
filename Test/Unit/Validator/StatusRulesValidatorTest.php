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

use Magento\Framework\DataObject;
use Magento\Framework\Exception\ValidatorException;
use Magento\Sales\Model\ResourceModel\Order\Status\Collection;
use Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory;
use MageTips\Odoo\Validator\StatusRulesValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: StatusRulesValidator.
 */
class StatusRulesValidatorTest extends TestCase
{
    public static function refused(): array
    {
        return [
            'two rules for one situation' => [[['situation' => 'paid'], ['situation' => 'paid']]],
            'email without a comment' => [[['situation' => 'paid', 'comment' => '0', 'notify' => '1']]],
            'update that does nothing' => [[['situation' => 'paid', 'action' => 'update', 'comment' => '0']]],
            'status without a state' => [[['situation' => 'paid', 'status' => 'loose']]],
        ];
    }

    #[DataProvider('refused')]
    public function testBadRowsAreRefused(array $rows): void
    {
        $this->expectException(ValidatorException::class);

        $this->validator()->validate($rows);
    }

    public function testAssignedOrEmptyStatusIsAccepted(): void
    {
        $this->expectNotToPerformAssertions();

        $this->validator()->validate([
            ['situation' => 'paid', 'status' => 'processing'],
            ['situation' => 'cancelled', 'status' => ''],
        ]);
    }

    private function validator(): StatusRulesValidator
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('joinStates')->willReturn([
            new DataObject(['status' => 'processing', 'state' => 'processing']),
            new DataObject(['status' => 'loose', 'state' => null]),
        ]);
        $factory = $this->createStub(CollectionFactory::class);
        $factory->method('create')->willReturn($collection);

        return new StatusRulesValidator($factory);
    }
}
