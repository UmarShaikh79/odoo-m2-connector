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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\System;

use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * Integration test: the connector's configuration page.
 *
 * @magentoAppArea adminhtml
 */
class ConfigPageTest extends AbstractBackendController
{
    public function testPageShowsThePaymentJournalRows(): void
    {
        $this->dispatch('backend/admin/system_config/edit/section/magetips_odoo');

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('Payments to create in Odoo', $body);
        $this->assertStringContainsString('Add payment method', $body);
        $this->assertStringContainsString('Stock direction', $body);
        $this->assertStringContainsString('Import shipments from Odoo', $body);
        $this->assertStringContainsString('checkmo', $body);
    }
}
