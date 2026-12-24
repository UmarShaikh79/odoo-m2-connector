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

namespace MageTips\Odoo\Test\Unit\Service\Export\Order;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\CustomerIds;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Mapper\Order\OrderLinesMapper;
use MageTips\Odoo\Mapper\Order\SaleOrderMapper;
use MageTips\Odoo\Mapper\Order\SaleOrderPayloadMapper;
use MageTips\Odoo\Service\Export\Customer\ResolveCustomerService;
use MageTips\Odoo\Service\Export\Order\ConfirmOrderService;
use MageTips\Odoo\Service\Export\Order\ExportOrderService;
use MageTips\Odoo\Service\Export\Payment\ExportPaymentService;
use MageTips\Odoo\Service\Export\Price\ResolvePricelistService;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Service\Payload\StorePayloadService;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ExportOrderService.
 */
class ExportOrderServiceTest extends TestCase
{
    /**
     * @var string[]
     */
    private array $calls = [];

    /**
     * Exporter whose Odoo answers each method with the given value, or throws it.
     *
     * @param array $answers
     * @return ExportOrderService
     */
    private function exporter(array $answers): ExportOrderService
    {
        $this->calls = [];
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(function (string $model, string $method) use ($answers): array {
            $this->calls[] = $method;
            if ($answers[$method] instanceof \Exception) {
                throw $answers[$method];
            }
            return $answers[$method];
        });
        $lines = $this->createStub(OrderLinesMapper::class);
        $lines->method('map')->willReturn([]);
        $customers = $this->createStub(ResolveCustomerService::class);
        $customers->method('execute')->willReturn(new CustomerIds(['partner_id' => 1]));

        return new ExportOrderService(
            $odoo,
            $lines,
            $customers,
            new SaleOrderMapper(),
            new SaleOrderPayloadMapper($this->createStub(Config::class)),
            $this->createStub(StorePayloadService::class),
            $this->createStub(ApplyMappingsService::class),
            $this->createStub(ExportPaymentService::class),
            $this->createStub(ResolvePricelistService::class),
            $this->createStub(ConfirmOrderService::class)
        );
    }

    /**
     * Order with a number and a total.
     *
     * @return OrderInterface
     */
    private function order(): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getIncrementId')->willReturn('000000001');
        $order->method('getGrandTotal')->willReturn(33.8);
        return $order;
    }

    public function testOrderAlreadyInOdooIsNotCreatedAgain(): void
    {
        $this->assertSame(9, $this->exporter(['search' => [9]])->execute($this->order()));
        $this->assertSame(['search'], $this->calls);
    }

    public function testMatchingTotalsGiveNoWarning(): void
    {
        $exporter = $this->exporter(['search' => [], 'create' => [5], 'read' => [['amount_total' => 33.8]]]);

        $this->assertSame(5, $exporter->execute($this->order()));
        $this->assertNull($exporter->getWarning());
    }

    public function testDifferentTotalsGiveAWarning(): void
    {
        $exporter = $this->exporter(['search' => [], 'create' => [5], 'read' => [['amount_total' => 23.0]]]);
        $exporter->execute($this->order());

        $this->assertSame('Totals differ: Magento 33.80, Odoo 23.00', (string)$exporter->getWarning());
    }

    public function testFailedTotalCheckDoesNotFailTheExport(): void
    {
        $exporter = $this->exporter(['search' => [], 'create' => [5], 'read' => new TransientException(__('down'))]);

        $this->assertSame(5, $exporter->execute($this->order()));
        $this->assertNull($exporter->getWarning());
    }
}
