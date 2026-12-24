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

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use MageTips\Odoo\Service\Import\OrderSync\FindChangedOrdersService;
use MageTips\Odoo\Service\Import\OrderSync\SyncOrderStatusService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration tests: order changes in Odoo are reported and nothing else.
 *
 * @magentoAppArea crontab
 */
class OrderStatusReportTest extends AbstractOdooTestCase
{
    private const ODOO_ORDER_ID = 55;

    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/order_sync/enabled 1
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testCancellationIsReportedWithoutCancellingTheOrder(): void
    {
        $order = $this->loadOrder('100000001');
        $resource = $this->objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->insert($resource->getTableName('magetips_odoo_message_log'), [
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
            'state' => 'cancel',
            'amount_total' => 100.0,
            'invoice_ids' => [],
        ]]);
        $service = $this->objectManager->create(SyncOrderStatusService::class);

        $this->assertSame(1, $service->execute());

        $rows = $connection->fetchAll(
            $connection->select()->from($resource->getTableName('magetips_odoo_status_change'))
        );
        $this->assertCount(1, $rows);
        $this->assertSame('cancelled', $rows[0]['situation']);
        $this->assertSame('apply', $rows[0]['result']);
        $this->assertSame($order->getState(), $this->loadOrder('100000001')->getState());
        // The next run starts from Odoo's time, and the same state adds nothing.
        $this->assertSame(
            '2026-06-01 10:00:00',
            $flags->getFlagData(FindChangedOrdersService::ORDER_CURSOR)
        );
        $this->assertSame(0, $service->execute());
    }
}
