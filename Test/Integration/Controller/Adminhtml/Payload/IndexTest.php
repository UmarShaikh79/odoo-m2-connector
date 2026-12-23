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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\Payload;

use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * Stored payloads page, including the access rules.
 */
#[DbIsolation(true)]
class IndexTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageTips_Odoo::payload';

    /** @var string */
    protected $uri = 'backend/magetips_odoo/payload/index';

    public function testPageShowsTheGrid(): void
    {
        $this->dispatch($this->uri);

        $this->assertStringContainsString('magetips_odoo_payload_listing', $this->getResponse()->getBody());
    }
}
