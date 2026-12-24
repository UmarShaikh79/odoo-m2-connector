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

use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Data\Mapping;
use MageTips\Odoo\Exception\OdooUnavailableException;
use MageTips\Odoo\Service\Export\Order\ProcessOrderExportService;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Export and cancellation of a real Magento order.
 */
#[DbIsolation(true)]
class OrderExportTest extends AbstractOdooTestCase
{
    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testOrderIsExportedWithItsPayloadStored(): void
    {
        $this->odoo->answerFrom('order_export');

        $orderId = $this->export();

        $record = $this->objectManager->create(MessageLogRepositoryInterface::class)->getByOrderId($orderId);
        $this->assertSame(MessageLogInterface::SUCCESS, $record->getStatus());
        $this->assertSame(900, $record->getOdooOrderId());
        $sent = $this->odoo->getCalls('sale.order.create')[0]['vals_list'][0];
        $this->assertSame('100000001', $sent['client_order_ref']);
        $this->assertSame(1, $this->countRows('magetips_odoo_payload_log'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testMappedValueIsSentWithTheOrder(): void
    {
        $mapping = new Mapping([
            'entity_type' => 'order',
            'scope' => 'default',
            'scope_id' => 0,
            'direction' => 'export',
            'odoo_model' => 'sale.order',
            'odoo_field' => 'x_number',
            'source_type' => 'order_column',
            'magento_field' => 'increment_id',
        ]);
        $this->objectManager->create(MappingRepositoryInterface::class)->save($mapping);
        $this->odoo->answerFrom('order_export');

        $this->export();

        $sent = $this->odoo->getCalls('sale.order.create')[0]['vals_list'][0];
        $this->assertSame('100000001', $sent['x_number']);
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testLineAndAddressMappingsAreSent(): void
    {
        $this->map('order_line', 'sale.order.line', 'x_sku', 'product', 'sku');
        $this->map('order_line', 'sale.order.line', 'x_qty', 'item_column', 'qty_ordered');
        $this->map('billing_address', 'res.partner', 'x_town', 'address_column', 'city');
        $this->map('shipping_address', 'res.partner', 'x_zip', 'address_column', 'postcode');
        $this->odoo->answerFrom('order_export');
        // No contact exists yet, so both are created.
        $this->odoo->answer('res.partner.search', []);
        $this->odoo->answer('res.partner.search_read', []);
        $this->odoo->answer('res.partner.create', [55]);

        $this->export();

        $line = $this->odoo->getCalls('sale.order.create')[0]['vals_list'][0]['order_line'][0][2];
        $this->assertSame('simple', $line['x_sku']);
        $this->assertArrayHasKey('x_qty', $line);
        $contacts = [];
        foreach ($this->odoo->getCalls('res.partner.create') as $call) {
            $values = $call['vals_list'][0];
            $contacts[$values['type'] ?? 'customer'] = $values;
        }
        $this->assertArrayHasKey('x_town', $contacts['invoice']);
        $this->assertArrayHasKey('x_zip', $contacts['delivery']);
        $this->assertArrayNotHasKey('x_town', $contacts['customer']);
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config(
        'magetips_odoo/general/payment_journals',
        '{"_1":{"method":"checkmo","journal":"BNK1"}}',
        'store',
        'default'
    )]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testPaymentIsCreatedForAMappedMethod(): void
    {
        $this->odoo->answerFrom('order_export');
        $this->odoo->answer('account.journal.search', [4]);
        $this->odoo->answer('res.currency.search', [1]);
        $this->odoo->answer('sale.order.read', [['partner_id' => [3, 'Buyer'], 'amount_total' => 100.0]]);
        $this->odoo->answer('account.payment.create', [9]);

        $this->export();

        $payment = $this->odoo->getCalls('account.payment.create')[0]['vals_list'][0];
        $this->assertSame(3, $this->odoo->getCalls('sale.order.create')[0]['vals_list'][0]['pricelist_id']);
        $this->assertSame(['100000001', 4, 3], [$payment['memo'], $payment['journal_id'], $payment['partner_id']]);
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/confirm_payment_methods', 'checkmo', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testOrderOfAChosenMethodIsConfirmed(): void
    {
        $this->odoo->answerFrom('order_export');
        // The fake keeps one answer, so the order looks confirmed only after the call was made.
        $this->odoo->answer('sale.order.read', [['state' => 'draft', 'amount_total' => 100.0]]);

        $this->export();

        $this->assertCount(1, $this->odoo->getCalls('sale.order.action_confirm'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testUnknownSkuParksTheOrder(): void
    {
        $this->odoo->answerFrom('order_export');
        $this->odoo->answer('product.product.search', []);

        $orderId = $this->export();

        $record = $this->objectManager->create(MessageLogRepositoryInterface::class)->getByOrderId($orderId);
        $this->assertSame(MessageLogInterface::DEAD, $record->getStatus());
        $this->assertSame([], $this->odoo->getCalls('res.partner.create'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testOutageSchedulesARetry(): void
    {
        $this->odoo->answer('sale.order.search', new OdooUnavailableException(__('down')));

        $orderId = $this->export();

        $record = $this->objectManager->create(MessageLogRepositoryInterface::class)->getByOrderId($orderId);
        $this->assertSame(MessageLogInterface::RETRY, $record->getStatus());
        $this->assertNotNull($record->getNextAttemptAt());
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testOrderCancelledBeforeTheExportIsNeverCreated(): void
    {
        $this->odoo->answerFrom('order_export');
        $this->odoo->answer('sale.order.search_read', []);
        $order = $this->loadOrder('100000001');
        $order->setState(Order::STATE_CANCELED)->setStatus('canceled');
        $this->objectManager->get(OrderRepositoryInterface::class)->save($order);

        $orderId = $this->export();

        $record = $this->objectManager->get(MessageLogRepositoryInterface::class)->getByOrderId($orderId);
        $this->assertSame(MessageLogInterface::CANCELLED, $record->getStatus());
        $this->assertSame([], $this->odoo->getCalls('sale.order.create'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testCancelledOrderIsCancelledInOdoo(): void
    {
        $this->odoo->answerFrom('order_export');
        $orderId = $this->export();
        $this->odoo->answer('sale.order.search_read', [['id' => 900, 'name' => 'S900', 'picking_ids' => []]]);
        $this->odoo->answer('sale.order.read', [['state' => 'cancel']]);

        $this->objectManager->create(OrderQueueService::class)->requestCancel($orderId);
        $this->objectManager->create(ProcessOrderExportService::class)->execute($orderId);

        $record = $this->objectManager->create(MessageLogRepositoryInterface::class)->getByOrderId($orderId);
        $this->assertSame(MessageLogInterface::CANCELLED, $record->getStatus());
        $this->assertCount(1, $this->odoo->getCalls('sale.order.action_cancel'));
    }

    private function map(string $entity, string $model, string $field, string $source, string $magentoField): void
    {
        $mapping = new Mapping([
            'entity_type' => $entity,
            'scope' => 'default',
            'scope_id' => 0,
            'direction' => 'export',
            'odoo_model' => $model,
            'odoo_field' => $field,
            'source_type' => $source,
            'magento_field' => $magentoField,
        ]);
        $this->objectManager->create(MappingRepositoryInterface::class)->save($mapping);
    }

    private function export(): int
    {
        $orderId = (int)$this->loadOrder('100000001')->getEntityId();
        $this->objectManager->create(OrderQueueService::class)->register($orderId, '100000001');
        $this->objectManager->create(ProcessOrderExportService::class)->execute($orderId);

        return $orderId;
    }
}
