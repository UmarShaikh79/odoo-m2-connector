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

use MageTips\Odoo\Data\Mapping;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Validator\MappingValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: MappingValidator.
 */
class MappingValidatorTest extends TestCase
{
    private const VALID = [
        'entity_type' => 'order',
        'scope' => 'default',
        'scope_id' => 0,
        'direction' => 'export',
        'odoo_model' => 'sale.order',
        'odoo_field' => 'x_gift_note',
        'source_type' => 'order_column',
        'magento_field' => 'customer_note',
        'send_on' => 'both',
    ];

    public function testValidMappingPasses(): void
    {
        $this->expectNotToPerformAssertions();

        (new MappingValidator())->validate(new Mapping(self::VALID));
    }

    #[DataProvider('mistakes')]
    public function testMistakesAreRejected(array $change): void
    {
        $this->expectException(MappingException::class);

        (new MappingValidator())->validate(new Mapping(array_merge(self::VALID, $change)));
    }

    public static function mistakes(): array
    {
        return [
            'unknown entity' => [['entity_type' => 'product']],
            'import direction' => [['direction' => 'import']],
            'wrong model' => [['odoo_model' => 'res.partner']],
            'unknown level' => [['scope' => 'planet']],
            'default with an id' => [['scope_id' => 2]],
            'store without an id' => [['scope' => 'stores']],
            'bad field name' => [['odoo_field' => 'Bad Field']],
            'core field' => [['odoo_field' => 'partner_id']],
            'unknown source' => [['source_type' => 'guess']],
            'no magento field' => [['magento_field' => null]],
            'fixed value missing' => [['source_type' => 'static', 'default_value' => null]],
            'unknown send on' => [['send_on' => 'never']],
        ];
    }
}
