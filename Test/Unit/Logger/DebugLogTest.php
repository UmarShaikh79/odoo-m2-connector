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

namespace MageTips\Odoo\Test\Unit\Logger;

use MageTips\Odoo\Logger\PayloadLogger;
use MageTips\Odoo\Logger\PayloadMasker;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: PayloadLogger.
 */
class DebugLogTest extends TestCase
{
    /**
     * Run one call through the debug log and return what was written.
     *
     * @param bool $enabled
     * @param string $model
     * @param array $payload
     * @param int $status
     * @param string $body
     * @return string
     */
    private function written(bool $enabled, string $model, array $payload, int $status, string $body): string
    {
        $config = $this->createStub(Config::class);
        $config->method('isDebugEnabled')->willReturn($enabled);
        $written = '';
        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('debug')->willReturnCallback(function ($message, array $context) use (&$written): void {
            $written .= $message . ' ' . json_encode($context);
        });
        (new PayloadLogger($config, new PayloadMasker(), $logger))
            ->record($model, 'create', $payload, $status, $body, 0.1);
        return $written;
    }

    public function testNothingIsWrittenWhenSwitchedOff(): void
    {
        $this->assertSame('', $this->written(false, 'res.partner', [], 200, '[1]'));
    }

    public function testPersonalDataIsMasked(): void
    {
        $payload = [
            'domain' => [['email', '=', 'jane@example.com']],
            'vals_list' => [['name' => 'Jane Doe', 'street' => 'Hauptstr. 1', 'zip' => '10115', 'country_id' => 57]],
        ];
        $written = $this->written(true, 'res.partner', $payload, 200, '[{"id":4,"partner_id":[9,"Jane Doe"]}]');

        foreach (['jane', 'Jane', 'Hauptstr', '10115'] as $secret) {
            $this->assertStringNotContainsString($secret, $written);
        }
        $this->assertStringContainsString('"country_id":57', $written);
    }

    public function testOrderNumbersAndSkusStayReadable(): void
    {
        $payload = ['domain' => [['default_code', '=', 'SKU-A']], 'client_order_ref' => '000000035'];
        $written = $this->written(true, 'product.product', $payload, 200, '[7]');

        $this->assertStringContainsString('SKU-A', $written);
        $this->assertStringContainsString('000000035', $written);
    }

    public function testOnlyTheErrorMessageIsKeptWithoutEmail(): void
    {
        $body = '{"message":"No access for jane@example.com","debug":"Traceback Jane Doe"}';
        $written = $this->written(true, 'sale.order', [], 403, $body);

        $this->assertStringContainsString('No access for ***', $written);
        $this->assertStringNotContainsString('Traceback', $written);
    }
}
