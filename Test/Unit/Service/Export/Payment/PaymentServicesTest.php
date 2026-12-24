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

namespace MageTips\Odoo\Test\Unit\Service\Export\Payment;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\TenderLine;
use MageTips\Odoo\Exception\PaymentException;
use MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper;
use MageTips\Odoo\Mapper\Payment\TenderLinesMapper;
use MageTips\Odoo\Service\Export\Payment\CancelPaymentService;
use MageTips\Odoo\Service\Export\Payment\ExportPaymentService;
use MageTips\Odoo\Service\Export\Payment\ResolveJournalService;
use MageTips\Odoo\Service\Export\Price\ResolveCurrencyService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ExportPaymentService and CancelPaymentService.
 */
class PaymentServicesTest extends TestCase
{
    /** @var string[] */
    private array $calls = [];

    public function testPaymentIsCreatedOnce(): void
    {
        $this->export(['account.payment.search' => []]);
        $this->assertContains('account.payment.create', $this->calls);

        $this->calls = [];
        $this->export(['account.payment.search' => [9]]);
        $this->assertSame(['account.payment.search'], $this->calls);
    }

    public function testUnknownJournalStops(): void
    {
        $this->expectException(PaymentException::class);
        $this->export(['account.payment.search' => [], 'account.journal.search' => []]);
    }

    public function testDraftPaymentIsCancelled(): void
    {
        $this->cancel(['BNK1'], [['id' => 9, 'state' => 'draft']]);

        $this->assertContains('account.payment.action_cancel', $this->calls);
    }

    public function testPostedPaymentIsLeftAlone(): void
    {
        $this->expectException(PaymentException::class);
        $this->cancel(['BNK1'], [['id' => 9, 'state' => 'posted']]);
    }

    public function testShopWithoutPaymentsNeverAsksOdoo(): void
    {
        $this->cancel([], []);

        $this->assertSame([], $this->calls);
    }

    private function export(array $answers): void
    {
        $answers += [
            'account.journal.search' => [4],
            'res.currency.search' => [1],
            'sale.order.read' => [['partner_id' => [3, 'Buyer']]],
            'account.payment.create' => [9],
        ];
        $line = new TenderLine(['method' => 'checkmo', 'currency_code' => 'EUR', 'order_number' => '1']);
        $lines = $this->createStub(TenderLinesMapper::class);
        $lines->method('map')->willReturn($line);
        $config = $this->config(['checkmo' => 'BNK1']);
        $odoo = $this->odoo($answers);
        $service = new ExportPaymentService(
            $odoo,
            $lines,
            new PaymentPayloadMapper($config),
            $config,
            $this->createStub(StorePayloadService::class),
            new ResolveCurrencyService($odoo),
            new ResolveJournalService($odoo)
        );

        $service->execute($this->createStub(OrderInterface::class), 7);
    }

    private function cancel(array $journals, array $payments): void
    {
        $config = $this->config($journals);
        $odoo = $this->odoo(['account.payment.search_read' => $payments, 'account.payment.action_cancel' => true]);

        (new CancelPaymentService($odoo, new PaymentPayloadMapper($config), $config))->execute('1');
    }

    private function config(array $journals): Config
    {
        $config = $this->createStub(Config::class);
        $config->method('getPaymentJournals')->willReturn($journals);
        $config->method('getOdooVersion')->willReturn(19);

        return $config;
    }

    private function odoo(array $answers): OdooClient
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(function (string $model, string $method) use ($answers): mixed {
            $this->calls[] = $model . '.' . $method;

            return $answers[$model . '.' . $method];
        });

        return $odoo;
    }
}
