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

use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Mapper\Field\OdooFieldMapper;
use MageTips\Odoo\Service\Mapping\GetOdooFieldsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: GetOdooFieldsService.
 */
class GetOdooFieldsServiceTest extends TestCase
{
    public function testReadonlyListAndCoreFieldsAreLeftOut(): void
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturn([
            'x_note' => ['string' => 'Note', 'type' => 'char', 'readonly' => false, 'required' => true],
            'amount_total' => ['string' => 'Total', 'type' => 'monetary', 'readonly' => true],
            'tag_ids' => ['string' => 'Tags', 'type' => 'many2many', 'readonly' => false],
            'partner_id' => ['string' => 'Customer', 'type' => 'many2one', 'readonly' => false],
        ]);

        $fields = (new GetOdooFieldsService($odoo, new OdooFieldMapper()))->execute('order');

        $this->assertCount(1, $fields);
        $this->assertSame('x_note', $fields[0]->getCode());
        $this->assertSame('Note', $fields[0]->getLabel());
        $this->assertTrue($fields[0]->getIsRequired());
    }

    public function testUnknownEntityIsRejected(): void
    {
        $this->expectException(MappingException::class);

        (new GetOdooFieldsService($this->createStub(OdooClient::class), new OdooFieldMapper()))->execute('nonsense');
    }
}
