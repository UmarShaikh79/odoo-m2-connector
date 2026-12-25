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

use MageTips\Odoo\Data\Product\OdooAttribute;
use MageTips\Odoo\Exception\ProductException;
use MageTips\Odoo\Validator\ConfigurableExportValidator;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ConfigurableExportValidator.
 */
class ConfigurableExportValidatorTest extends TestCase
{
    public function testTheSameAttributesPassInAnyOrder(): void
    {
        $lines = [['attribute_id' => [2, 'Size']], ['attribute_id' => [1, 'Colour']]];

        (new ConfigurableExportValidator())->assertSameAttributes($lines, $this->attributes([1, 2]), 'shirt');
        $this->addToAssertionCount(1);
    }

    public function testAChangedSetOfAttributesIsStopped(): void
    {
        $this->expectException(ProductException::class);

        $lines = [['attribute_id' => [1, 'Colour']]];
        (new ConfigurableExportValidator())->assertSameAttributes($lines, $this->attributes([1, 2]), 'shirt');
    }

    private function attributes(array $ids): array
    {
        return array_map(static fn (int $id) => new OdooAttribute(['attribute_id' => $id]), $ids);
    }
}
