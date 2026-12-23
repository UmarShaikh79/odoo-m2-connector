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

namespace MageTips\Odoo\Test\Unit\Mapper\Payment;

use Magento\Sales\Api\Data\OrderPaymentInterface;
use Magento\Sales\Model\Order;
use MageTips\Odoo\Data\Odoo\TenderLine;
use MageTips\Odoo\Mapper\Payment\DefaultPaymentMapper;
use MageTips\Odoo\Mapper\Payment\PaymentMapperInterface;
use MageTips\Odoo\Mapper\Payment\PaymentMapperPool;
use MageTips\Odoo\Mapper\Payment\PaymentPayloadMapper;
use MageTips\Odoo\Mapper\Payment\TenderLinesMapper;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: tender line mappers.
 */
class TenderLinesMapperTest extends TestCase
{
    public function testMappedMethodGivesALine(): void
    {
        $line = $this->mapper(['checkmo' => 'BNK1'], [])->map($this->order('checkmo', 16.9));

        $this->assertSame(
            ['checkmo', 16.9, 'EUR', '2026-01-02', '000000001', 'TXN1'],
            [
                $line->getMethod(),
                $line->getAmount(),
                $line->getCurrencyCode(),
                $line->getDate(),
                $line->getOrderNumber(),
                $line->getTransactionId(),
            ]
        );
    }

    public function testNoLineWithoutJournalOrAmount(): void
    {
        $this->assertNull($this->mapper([], [])->map($this->order('checkmo', 16.9)));
        $this->assertNull($this->mapper(['checkmo' => 'BNK1'], [])->map($this->order('checkmo', 0)));
    }

    public function testAMethodCanHaveItsOwnMapper(): void
    {
        $own = new TenderLine();
        $custom = $this->createStub(PaymentMapperInterface::class);
        $custom->method('map')->willReturn($own);

        $line = $this->mapper(['paypal' => 'BNK1'], ['paypal' => $custom])->map($this->order('paypal', 5));

        $this->assertSame($own, $line);
    }

    #[DataProvider('versions')]
    public function testPayloadNamesTheOrderNumberField(int $version, string $field): void
    {
        $line = $this->mapper(['checkmo' => 'BNK1'], [])->map($this->order('checkmo', 16.9));
        $config = $this->createStub(Config::class);
        $config->method('getOdooVersion')->willReturn($version);

        $payload = (new PaymentPayloadMapper($config))->map($line, 3, 4, 5);

        $this->assertSame('000000001', $payload[$field]);
        $this->assertSame([3, 4, 5], [$payload['partner_id'], $payload['journal_id'], $payload['currency_id']]);
    }

    public static function versions(): array
    {
        return [[17, 'ref'], [18, 'memo'], [20, 'memo']];
    }

    private function mapper(array $journals, array $custom): TenderLinesMapper
    {
        $config = $this->createStub(Config::class);
        $config->method('getPaymentJournals')->willReturn($journals);

        return new TenderLinesMapper(new PaymentMapperPool(new DefaultPaymentMapper(), $custom), $config);
    }

    private function order(string $method, float $total): Order
    {
        $payment = $this->createStub(Order\Payment::class);
        $payment->method('getMethod')->willReturn($method);
        $payment->method('getLastTransId')->willReturn('TXN1');
        $order = $this->createStub(Order::class);
        $order->method('getPayment')->willReturn($payment);
        $order->method('getGrandTotal')->willReturn($total);
        $order->method('getOrderCurrencyCode')->willReturn('EUR');
        $order->method('getCreatedAt')->willReturn('2026-01-02 10:00:00');
        $order->method('getIncrementId')->willReturn('000000001');

        return $order;
    }
}
