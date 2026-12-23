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

namespace MageTips\Odoo\Test\Integration;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\OrderFactory;
use Magento\TestFramework\Helper\Bootstrap;
use MageTips\Odoo\Queue\Publisher\InboundPublisher;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Queue\Publisher\ProductExportPublisher;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Test\Integration\Fake\FakeInboundPublisher;
use MageTips\Odoo\Test\Integration\Fake\FakeOdooClient;
use MageTips\Odoo\Test\Integration\Fake\FakeOrderExportPublisher;
use MageTips\Odoo\Test\Integration\Fake\FakeProductExportPublisher;
use PHPUnit\Framework\TestCase;

/**
 * Base of the service tests: real database, fake Odoo, no broker.
 */
abstract class AbstractOdooTestCase extends TestCase
{
    /** @var ObjectManagerInterface */
    protected ObjectManagerInterface $objectManager;

    /** @var FakeOdooClient */
    protected FakeOdooClient $odoo;

    /** @var FakeOrderExportPublisher */
    protected FakeOrderExportPublisher $orderPublisher;

    /** @var FakeInboundPublisher */
    protected FakeInboundPublisher $inboundPublisher;

    /** @var FakeProductExportPublisher */
    protected FakeProductExportPublisher $productPublisher;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->odoo = $this->fake(FakeOdooClient::class, OdooClient::class);
        $this->orderPublisher = $this->fake(FakeOrderExportPublisher::class, OrderExportPublisher::class);
        $this->inboundPublisher = $this->fake(FakeInboundPublisher::class, InboundPublisher::class);
        $this->productPublisher = $this->fake(FakeProductExportPublisher::class, ProductExportPublisher::class);
    }

    /**
     * Put a fake in place of a class. The same fake object is kept, as services may hold on to it.
     *
     * @param string $fakeClass
     * @param string $realClass
     * @return object
     */
    private function fake(string $fakeClass, string $realClass): object
    {
        $fake = $this->objectManager->get($fakeClass);
        $fake->reset();
        $this->objectManager->addSharedInstance($fake, $realClass);

        return $fake;
    }

    /**
     * Load an order by its number.
     *
     * @param string $incrementId
     * @return OrderInterface
     */
    protected function loadOrder(string $incrementId): OrderInterface
    {
        return $this->objectManager->get(OrderFactory::class)->create()->loadByIncrementId($incrementId);
    }

    /**
     * Count rows of a table.
     *
     * @param string $table
     * @return int
     */
    protected function countRows(string $table): int
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $db = $resource->getConnection();

        return (int)$db->fetchOne($db->select()->from($resource->getTableName($table), 'COUNT(*)'));
    }
}
