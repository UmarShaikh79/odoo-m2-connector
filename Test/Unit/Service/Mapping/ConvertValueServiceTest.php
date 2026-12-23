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

namespace MageTips\Odoo\Test\Unit\Service\Mapping;

use MageTips\Odoo\Data\Mapping;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Service\Mapping\ConvertValueService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ConvertValueService.
 *
 * @since 1.0.0
 */
class ConvertValueServiceTest extends TestCase
{
    public static function values(): array
    {
        return [
            'text' => ['text', 'abc', 'abc'],
            'integer' => ['integer', '12', 12],
            'decimal' => ['decimal', '12.50', 12.5],
            'boolean no' => ['boolean', '0', false],
            'boolean yes' => ['boolean', true, true],
            'date' => ['date', '2026-03-04 10:11:12', '2026-03-04'],
            'datetime' => ['datetime', '2026-03-04 10:11:12', '2026-03-04 10:11:12'],
            'list' => ['text', ['a', 'b'], 'a, b'],
            'empty' => ['text', null, null],
        ];
    }

    #[DataProvider('values')]
    public function testConversion(string $conversion, mixed $value, mixed $expected): void
    {
        $mapping = new Mapping(['conversion' => $conversion]);

        $this->assertSame($expected, (new ConvertValueService())->execute($mapping, $value));
    }

    public function testValueMapAndFallback(): void
    {
        $mapping = new Mapping(['value_map' => '{"web":"5"}', 'default_value' => 'web', 'conversion' => 'integer']);

        $this->assertSame(5, (new ConvertValueService())->execute($mapping, ''));
    }

    public function testTextIsNotSentAsZero(): void
    {
        $this->expectException(MappingException::class);

        (new ConvertValueService())->execute(new Mapping(['conversion' => 'integer']), 'abc');
    }
}
