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

use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use MageTips\Odoo\Exception\OdooUnavailableException;
use MageTips\Odoo\Service\Odoo\OdooClient;
use PHPUnit\Framework\TestCase;

/**
 * The real client against an address where nothing listens.
 */
#[DbIsolation(true)]
class OdooClientTest extends TestCase
{
    #[Config('magetips_odoo/general/base_uri', 'http://127.0.0.1:1', 'store', 'default')]
    public function testUnreachableOdooIsTemporary(): void
    {
        $this->expectException(OdooUnavailableException::class);

        Bootstrap::getObjectManager()->create(OdooClient::class)->call('sale.order', 'search', []);
    }
}
