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

namespace MageTips\Odoo\Test\Unit\Service\Odoo;

use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Odoo\Transport\Json2Transport;
use MageTips\Odoo\Service\Odoo\Transport\JsonRpcTransport;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: OdooClient.
 */
class OdooClientTest extends TestCase
{
    #[DataProvider('versions')]
    public function testApiFollowsTheVersion(int $version, string $expected): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn($version);
        $json2 = $this->createStub(Json2Transport::class);
        $json2->method('send')->willReturn('json2');
        $jsonRpc = $this->createStub(JsonRpcTransport::class);
        $jsonRpc->method('send')->willReturn('jsonrpc');
        $client = new OdooClient($config, $json2, $jsonRpc);

        $this->assertSame($expected, $client->call('sale.order', 'search', []));
    }

    public static function versions(): array
    {
        return [[17, 'jsonrpc'], [18, 'jsonrpc'], [19, 'json2'], [20, 'json2']];
    }
}
