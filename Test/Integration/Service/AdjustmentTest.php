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

use Magento\Framework\Event\ManagerInterface;
use Magento\Sales\Api\CreditmemoManagementInterface;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface as Queue;
use MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher;
use MageTips\Odoo\Service\Export\Adjustment\ProcessAdjustmentService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;
use MageTips\Odoo\Test\Integration\Fake\FakeAdjustmentExportPublisher;

/**
 * Credit memos and partial cancellations of a real Magento order.
 *
 * The commit events do not fire inside the test transaction, so they are dispatched here.
 */
#[DbIsolation(true)]
class AdjustmentTest extends AbstractOdooTestCase
{
    /** @var FakeAdjustmentExportPublisher */
    private FakeAdjustmentExportPublisher $publisher;

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/creditmemo_export', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/invoice.php')]
    public function testCreditMemoBecomesADraftCreditNote(): void
    {
        $this->odoo->answerFrom('creditmemo');
        $creditmemo = $this->refund();

        $this->dispatchCreditmemo($creditmemo);
        $this->dispatchCreditmemo($creditmemo);
        $this->assertCount(1, $this->publisher->getPublished());
        $id = $this->publisher->getPublished()[0];
        $this->process($id);

        $this->assertSame(Queue::SUCCESS, $this->rowStatus($id));
        $sent = $this->odoo->getCalls('account.move.create')[0]['vals_list'][0];
        $this->assertSame('out_refund', $sent['move_type']);
        $this->assertSame($creditmemo->getIncrementId(), $sent['ref']);
        $this->assertSame('S00900', $sent['invoice_origin']);
        $this->assertSame(102, $sent['partner_id']);
        $this->assertNoteContains('sent to Odoo');
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[Config('magetips_odoo/general/creditmemo_export', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/invoice.php')]
    public function testCreditMemoWaitsForTheOrder(): void
    {
        $creditmemo = $this->refund();
        $this->dispatchCreditmemo($creditmemo);
        $id = $this->publisher->getPublished()[0];

        $this->process($id);

        $this->assertSame(Queue::RETRY, $this->rowStatus($id));
        $this->assertSame([], $this->odoo->getCalls('account.move.create'));
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/invoice.php')]
    public function testShippedRefundIsIgnoredWhileTheSettingIsOff(): void
    {
        $creditmemo = $this->refund();
        foreach ($creditmemo->getOrder()->getItems() as $item) {
            $item->setQtyShipped($item->getQtyOrdered());
        }

        $this->dispatchCreditmemo($creditmemo);

        $this->assertSame([], $this->publisher->getPublished());
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testPartialCancellationLowersTheOdooLine(): void
    {
        $this->odoo->answerFrom('creditmemo');
        $this->odoo->answer('sale.order.line.search_read', [[
            'id' => 77,
            'product_id' => [42, 'Simple'],
            'product_uom_qty' => 2.0,
            'qty_delivered' => 0.0,
            'price_unit' => 10.0,
            'tax_ids' => [],
        ]]);
        $order = $this->loadOrder('100000001');
        foreach ($order->getItems() as $item) {
            $item->setQtyCanceled(1);
        }

        $this->dispatchOrderSaved($order);
        $this->dispatchOrderSaved($order);
        $this->assertCount(1, $this->publisher->getPublished());
        $id = $this->publisher->getPublished()[0];
        // The service loads the order again; the repository returns the changed one.
        $this->objectManager->get(\Magento\Sales\Api\OrderRepositoryInterface::class)
            ->get((int)$order->getEntityId())
            ->getItems();
        foreach ($this->loadedOrder($order)->getItems() as $item) {
            $item->setQtyCanceled(1);
        }
        $this->process($id);

        $this->assertSame(Queue::SUCCESS, $this->rowStatus($id));
        $write = $this->odoo->getCalls('sale.order.line.write')[0];
        $this->assertSame([77], $write['ids']);
        $this->assertSame(1.0, $write['vals']['product_uom_qty']);
    }

    #[Config('magetips_odoo/general/enabled', '1', 'store', 'default')]
    #[DataFixture('Magento/Sales/_files/invoice.php')]
    public function testRefundBeforeShippingLowersTheOdooOrderWithoutCreditNotes(): void
    {
        $this->odoo->answerFrom('creditmemo');
        $this->odoo->answer('sale.order.line.search_read', [[
            'id' => 77,
            'product_id' => [42, 'Simple'],
            'product_uom_qty' => 2.0,
            'qty_delivered' => 0.0,
            'price_unit' => 10.0,
            'tax_ids' => [],
        ]]);

        $this->dispatchCreditmemo($this->refund());
        $id = $this->publisher->getPublished()[0];
        $this->process($id);

        $this->assertSame(Queue::SUCCESS, $this->rowStatus($id));
        $write = $this->odoo->getCalls('sale.order.line.write')[0];
        $this->assertSame(0.0, $write['vals']['product_uom_qty']);
        $this->assertSame([], $this->odoo->getCalls('account.move.create'));
        $this->assertNoteContains('Odoo order lowered');
    }

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->publisher = $this->objectManager->get(FakeAdjustmentExportPublisher::class);
        $this->publisher->reset();
        $this->objectManager->addSharedInstance($this->publisher, AdjustmentExportPublisher::class);
    }

    private function refund(): CreditmemoInterface
    {
        $order = $this->loadOrder('100000001');
        $creditmemo = $this->objectManager->get(CreditmemoFactory::class)->createByOrder($order);
        $this->objectManager->create(CreditmemoManagementInterface::class)->refund($creditmemo, true);

        return $creditmemo;
    }

    private function dispatchCreditmemo(CreditmemoInterface $creditmemo): void
    {
        $this->objectManager->get(ManagerInterface::class)
            ->dispatch('sales_order_creditmemo_save_commit_after', ['creditmemo' => $creditmemo]);
    }

    private function dispatchOrderSaved(OrderInterface $order): void
    {
        $this->objectManager->get(ManagerInterface::class)
            ->dispatch('sales_order_save_commit_after', ['order' => $order]);
    }

    private function loadedOrder(OrderInterface $order): OrderInterface
    {
        return $this->objectManager->get(\Magento\Sales\Api\OrderRepositoryInterface::class)
            ->get((int)$order->getEntityId());
    }

    private function process(int $id): void
    {
        $this->objectManager->create(ProcessAdjustmentService::class)->execute($id);
    }

    private function rowStatus(int $id): string
    {
        return (string)$this->objectManager->create(Queue::class)->getById($id)->getStatus();
    }

    private function assertNoteContains(string $text): void
    {
        $histories = $this->loadOrder('100000001')->getStatusHistoryCollection();
        $comments = implode(' | ', $histories->getColumnValues('comment'));
        $this->assertStringContainsString($text, $comments);
    }
}
