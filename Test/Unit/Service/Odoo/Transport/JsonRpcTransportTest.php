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
use MageTips\Odoo\Data\Odoo\Response;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Odoo\Transport\JsonRpcTransport;
use MageTips\Odoo\Service\Odoo\Transport\SendRequestService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: JsonRpcTransport.
 */
class JsonRpcTransportTest extends TestCase
{
    /** @var array[] */
    private array $sent = [];

    private function transport(array ...$answers): JsonRpcTransport
    {
        $send = $this->createStub(SendRequestService::class);
        $send->method('execute')->willReturnCallback(function (string $url, array $headers, array $body): Response {
            $this->sent[] = $body['params'];

            return new Response(['status' => 200, 'body' => '']);
        });
        $send->method('decode')->willReturnOnConsecutiveCalls(...$answers);

        return new JsonRpcTransport($this->createStub(Config::class), $send);
    }

    public function testIdsAndValuesAreSentByPositionAndLoginHappensOnce(): void
    {
        $transport = $this->transport(['result' => 2], ['result' => true], ['result' => [7]]);

        $transport->send('res.partner', 'write', ['vals' => ['name' => 'A'], 'ids' => [5]]);
        $result = $transport->send('res.partner', 'search', ['domain' => [], 'limit' => 1]);

        $this->assertSame([7], $result);
        $this->assertSame(['common', 'object', 'object'], array_column($this->sent, 'service'));
        $this->assertSame([[5], ['name' => 'A']], $this->sent[1]['args'][5]);
        $this->assertEquals((object)[], $this->sent[1]['args'][6]);
        $this->assertEquals((object)['domain' => [], 'limit' => 1], $this->sent[2]['args'][6]);
    }

    public function testWrongLoginIsRetried(): void
    {
        $this->expectException(TransientException::class);
        $this->transport(['result' => false])->send('sale.order', 'search', []);
    }

    #[DataProvider('errors')]
    public function testErrorsAreSortedIntoRetryOrDead(string $name, string $expected): void
    {
        $error = ['message' => 'Odoo Server Error', 'data' => ['name' => $name, 'message' => 'boom']];

        $this->expectException($expected);
        $this->transport(['result' => 2], ['error' => $error])->send('sale.order', 'search', []);
    }

    public static function errors(): array
    {
        return [
            'access' => ['odoo.exceptions.AccessError', TransientException::class],
            'busy database' => ['psycopg2.errors.SerializationFailure', TransientException::class],
            'validation' => ['odoo.exceptions.ValidationError', PermanentException::class],
        ];
    }
}
