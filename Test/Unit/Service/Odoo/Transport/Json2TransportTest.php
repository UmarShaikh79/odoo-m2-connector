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

namespace MageTips\Odoo\Test\Unit\Service\Odoo\Transport;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Exception\OdooUnavailableException;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Logger\PayloadLogger;
use MageTips\Odoo\Service\Odoo\Transport\Json2Transport;
use MageTips\Odoo\Service\Odoo\Transport\SendRequestService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: Json2Transport and SendRequestService.
 */
class Json2TransportTest extends TestCase
{
    public function testRefusedAccessSaysWhy(): void
    {
        $this->expectException(OdooUnavailableException::class);
        $this->expectExceptionMessage('Odoo HTTP 403: Not allowed to read Payments');

        $request = $this->send(403, '{"message": "Not allowed to read Payments\\nmore"}');

        $request->execute('https://x.test', [], [], 'm', 'r', []);
    }

    private function send(int $status, string $body): SendRequestService
    {
        $curl = $this->createStub(Curl::class);
        $curl->method('getStatus')->willReturn($status);
        $curl->method('getBody')->willReturn($body);
        $factory = $this->createStub(CurlFactory::class);
        $factory->method('create')->willReturn($curl);

        return new SendRequestService($factory, new Json(), $this->createStub(PayloadLogger::class));
    }

    private function transport(int $status, string $body): Json2Transport
    {
        return new Json2Transport($this->createStub(Config::class), $this->send($status, $body));
    }

    #[DataProvider('responses')]
    public function testErrorsAreSortedIntoRetryOrDead(int $status, string $body, string $expected): void
    {
        $this->expectException($expected);
        $this->transport($status, $body)->send('sale.order', 'search', []);
    }

    public static function responses(): array
    {
        return [
            'server error' => [503, '', TransientException::class],
            'rate limit' => [429, '', TransientException::class],
            'bad key' => [401, '', TransientException::class],
            'maintenance page' => [200, '<html>', TransientException::class],
            'bad request' => [422, '{"message":"invalid field"}', PermanentException::class],
        ];
    }

    public function testSuccessReturnsDecodedBody(): void
    {
        $this->assertSame([5], $this->transport(200, '[5]')->send('sale.order', 'search', []));
    }
}
