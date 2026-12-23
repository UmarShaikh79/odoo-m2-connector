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

namespace MageTips\Odoo\Test\Integration\Service;

use MageTips\Odoo\Service\Mapping\GetMagentoFieldsService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration tests: Magento fields offered for mapping.
 */
class MagentoFieldsTest extends AbstractOdooTestCase
{
    public function testOrderOffersColumnsAndSimpleExtensionAttributes(): void
    {
        $fields = $this->fieldsBySource('order');

        $this->assertContains('customer_note', $fields['order_column']);
        $this->assertNotContains('shipping_assignments', $fields['extension'] ?? []);
    }

    public function testCustomerOffersItsAttributes(): void
    {
        $fields = $this->fieldsBySource('customer');

        $this->assertContains('taxvat', $fields['attribute']);
    }

    public function testAddressAndOrderLineOfferTheirOwnFields(): void
    {
        $address = $this->fieldsBySource('shipping_address');
        $line = $this->fieldsBySource('order_line');

        $this->assertContains('postcode', $address['address_column']);
        $this->assertContains('qty_ordered', $line['item_column']);
        $this->assertContains('name', $line['product']);
    }

    private function fieldsBySource(string $entity): array
    {
        $codes = [];
        foreach ($this->objectManager->create(GetMagentoFieldsService::class)->execute($entity) as $field) {
            $codes[$field->getSourceType()][] = $field->getCode();
        }

        return $codes;
    }
}
