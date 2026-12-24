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

// The config fixtures hold JSON and cannot be split over lines.
// phpcs:disable Generic.Files.LineLength

namespace MageTips\Odoo\Test\Integration\Service;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use Magento\Sales\Api\OrderRepositoryInterface;
use MageTips\Odoo\Service\Import\OrderSync\ApplyChangeService;
use MageTips\Odoo\Service\Import\OrderSync\FindChangedOrdersService;
use MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService;
use MageTips\Odoo\Service\Review\ApproveChangeService;
use MageTips\Odoo\Service\Review\CheckAgainService;
use MageTips\Odoo\Service\Review\DismissChangeService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration tests: order changes in Odoo are written to the order when the rule says so.
 *
 * @magentoAppArea crontab
 */
class OrderStatusUpdateTest extends AbstractOdooTestCase
{
    private const ODOO_ORDER_ID = 55;

    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/order_sync/enabled 1
     * @magentoConfigFixture default/magetips_odoo/general/enabled 1
     * @magentoConfigFixture current_store magetips_odoo/general/order_statuses fraud
     * @magentoConfigFixture current_store magetips_odoo/order_sync/rules {"a":{"situation":"confirmed","action":"update","status":"fraud","comment":"1","notify":"0"}}
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testStatusAndCommentAreWrittenOnceAndNotSentBack(): void
    {
        $this->prepare();
        $this->assertSame(1, $this->objectManager->create(SyncOrderStatusService::class)->execute());
        $row = $this->row();
        $this->assertSame('queued', $row['apply_state']);
        $apply = $this->objectManager->create(ApplyChangeService::class);

        $apply->execute((int)$row['entity_id']);

        $order = $this->loadOrder('100000001');
        $this->assertSame('fraud', $order->getStatus());
        $this->assertSame(1, $this->countOdooComments());
        $this->assertSame('done', $this->row()['apply_state']);
        $this->assertSame([], $this->orderPublisher->getPublished());

        // Somebody changes the status by hand: the same change is not written again.
        $order->setStatus('processing');
        $this->objectManager->get(OrderRepositoryInterface::class)->save($order);
        $apply->execute((int)$row['entity_id']);
        $this->assertSame('processing', $this->loadOrder('100000001')->getStatus());
        $this->assertSame(1, $this->countOdooComments());
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/order_sync/enabled 1
     * @magentoConfigFixture current_store magetips_odoo/order_sync/rules {"a":{"situation":"confirmed","action":"update","status":"complete","comment":"1","notify":"0"}}
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testStatusOfAnotherStateIsHeldAndNothingIsWritten(): void
    {
        $this->prepare();

        $this->objectManager->create(SyncOrderStatusService::class)->execute();

        $row = $this->row();
        $this->assertSame('hold', $row['result']);
        $this->assertSame('waiting', $row['apply_state']);
        $this->assertSame('processing', $this->loadOrder('100000001')->getStatus());
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/order_sync/enabled 1
     * @magentoConfigFixture current_store magetips_odoo/order_sync/rules {"a":{"situation":"confirmed","action":"update","status":"complete","comment":"1","notify":"1"}}
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testApprovedChangeAddsTheCommentAndStaysApproved(): void
    {
        $this->prepare();
        $sync = $this->objectManager->create(SyncOrderStatusService::class);
        $sync->execute();
        $id = (int)$this->row()['entity_id'];

        $this->objectManager->create(ApproveChangeService::class)->execute($id, 'jane');
        $sync->execute();
        $this->objectManager->create(ApplyChangeService::class)->execute($id);

        $row = $this->row();
        $this->assertSame(['approved', 'done', 'jane'], [$row['result'], $row['apply_state'], $row['reviewed_by']]);
        $this->assertSame('processing', $this->loadOrder('100000001')->getStatus());
        $this->assertSame(1, $this->countOdooComments());
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/order_sync/enabled 1
     * @magentoConfigFixture current_store magetips_odoo/order_sync/rules {"a":{"situation":"confirmed","action":"update","status":"","comment":"1","notify":"0"}}
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testCheckAgainQueuesAChangeWhoseCauseWasFixed(): void
    {
        $this->prepare();
        $orders = $this->objectManager->get(OrderRepositoryInterface::class);
        $order = $this->loadOrder('100000001');
        $order->hold();
        $orders->save($order);
        $this->objectManager->create(SyncOrderStatusService::class)->execute();
        $this->assertSame('hold', $this->row()['result']);
        $order = $this->loadOrder('100000001');
        $order->unhold();
        $orders->save($order);

        $checked = $this->objectManager->create(CheckAgainService::class)->execute([(int)$this->row()['entity_id']]);

        $this->assertSame(1, $checked);
        $this->assertSame('queued', $this->row()['apply_state']);
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/order_sync/enabled 1
     * @magentoConfigFixture current_store magetips_odoo/order_sync/rules {"a":{"situation":"confirmed","action":"update","status":"complete","comment":"1","notify":"0"}}
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testDismissedChangeStaysDismissed(): void
    {
        $this->prepare();
        $sync = $this->objectManager->create(SyncOrderStatusService::class);
        $sync->execute();

        $this->objectManager->create(DismissChangeService::class)->execute((int)$this->row()['entity_id'], 'jane');
        $sync->execute();

        $this->assertSame('dismissed', $this->row()['result']);
        $this->assertNull($this->row()['apply_state']);
        $this->assertSame(0, $this->countOdooComments());
    }

    private function prepare(): void
    {
        $order = $this->loadOrder('100000001');
        $resource = $this->objectManager->get(ResourceConnection::class);
        $resource->getConnection()->insert($resource->getTableName('magetips_odoo_message_log'), [
            'order_id' => $order->getEntityId(),
            'increment_id' => '100000001',
            'status' => 'success',
            'odoo_order_id' => self::ODOO_ORDER_ID,
        ]);
        $flags = $this->objectManager->get(FlagManager::class);
        $flags->saveFlag(FindChangedOrdersService::ORDER_CURSOR, '2026-01-01 00:00:00');
        $flags->saveFlag(FindChangedOrdersService::INVOICE_CURSOR, '2026-01-01 00:00:00');
        $this->odoo->answer(
            'sale.order.search_read',
            [['id' => self::ODOO_ORDER_ID, 'write_date' => '2026-06-01 10:00:00']]
        );
        $this->odoo->answer('sale.order.read', [[
            'id' => self::ODOO_ORDER_ID,
            'state' => 'sale',
            'amount_total' => (float)$order->getGrandTotal(),
            'invoice_ids' => [],
        ]]);
    }

    private function row(): array
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return $connection->fetchRow(
            $connection->select()->from($resource->getTableName('magetips_odoo_status_change'))
        );
    }

    private function countOdooComments(): int
    {
        $count = 0;
        foreach ($this->loadOrder('100000001')->getStatusHistories() as $history) {
            if (str_starts_with((string)$history->getComment(), 'Odoo: ')) {
                $count++;
            }
        }

        return $count;
    }
}
