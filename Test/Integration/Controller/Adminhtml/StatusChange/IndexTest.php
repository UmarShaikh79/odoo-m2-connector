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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\StatusChange;

use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * Integration tests: the status change grid and its settings.
 *
 * @since 1.0.0
 */
#[DbIsolation(true)]
class IndexTest extends AbstractBackendController
{
    /** @var string */
    protected $uri = 'backend/magetips_odoo/statuschange/index';

    /** @var string */
    protected $resource = 'MageTips_Odoo::log';

    public function testGridPageShowsTheListing(): void
    {
        $this->dispatch($this->uri);

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('Odoo Status Changes', $body);
        $this->assertStringContainsString('magetips_odoo_status_change_listing', $body);
    }

    public function testSettingsShowOneRowPerRuleWithAllStatuses(): void
    {
        $this->dispatch('backend/admin/system_config/edit/section/magetips_odoo');

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('Add rule', $body);
        $this->assertStringContainsString('lines_changed', $body);
        $this->assertStringContainsString('pending_payment', $body);
    }

    public function testRulesAreSaved(): void
    {
        // The settings form is only known in the admin area.
        $this->_objectManager->get(\Magento\Framework\Config\ScopeInterface::class)->setCurrentScope('adminhtml');
        $config = $this->_objectManager->create(\Magento\Config\Model\Config::class);
        $config->setSection('magetips_odoo');
        $rows = ['__empty' => '', '_1' => ['situation' => 'paid', 'action' => 'ignore', 'status' => 'processing']];
        $config->setGroups(['order_sync' => ['fields' => ['rules' => ['value' => $rows]]]]);
        $config->save();

        $rule = $this->_objectManager->create(\MageTips\Odoo\System\OrderSyncConfig::class);
        $this->_objectManager->get(\Magento\Framework\App\Config\ReinitableConfigInterface::class)->reinit();

        $this->assertSame('ignore', $rule->getRule('paid', 1)->getAction());
    }
}
