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

namespace MageTips\Odoo\Test\Unit\Mapper\Payload;

use MageTips\Odoo\Mapper\Payload\PayloadViewMapper;
use PHPUnit\Framework\TestCase;

class PayloadViewMapperTest extends TestCase
{
    public function testOrderLinesBecomeATable(): void
    {
        $mapper = new PayloadViewMapper();

        $document = $mapper->map([
            'partner_id' => 26,
            'order_line' => [
                [0, 0, ['product_id' => 1, 'tax_ids' => [[6, 0, [5]]]]],
                [0, 0, ['product_id' => 5, 'tax_ids' => [[6, 0, []]]]],
            ],
        ]);

        $this->assertCount(1, $document->getValues());
        $this->assertSame('26', $document->getValues()[0]->getText());
        $table = $document->getTables()[0];
        $this->assertSame(['Product id', 'Taxes'], $table->getColumns());
        $this->assertSame('5', $table->getRows()[0][1]->getText());
        $this->assertSame('No tax', $table->getRows()[1][1]->getText());
    }

    public function testMaskedAndEmptyValues(): void
    {
        $mapper = new PayloadViewMapper();

        $document = $mapper->map(['origin' => '***', 'zip' => false, 'ids' => [1, 2]]);

        [$origin, $zip, $ids] = $document->getValues();
        $this->assertTrue($origin->isHidden());
        $this->assertSame('—', $zip->getText());
        $this->assertSame('[1,2]', $ids->getText());
        $this->assertSame([], $document->getTables());
    }
}
