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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\Log;

use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Queue\Publisher\OrderExportPublisher;
use MageTips\Odoo\Test\Integration\Fake\FakeOrderExportPublisher;

/**
 * Replay of the orders selected in the grid.
 */
#[DbIsolation(true)]
class MassReplayTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageTips_Odoo::log_replay';

    /** @var string */
    protected $uri = 'backend/magetips_odoo/log/massReplay';

    /** @var string */
    protected $httpMethod = 'POST';

    #[DataFixture('MageTips_Odoo::Test/Integration/_files/dead_order.php')]
    public function testAclHasAccess(): void
    {
        $this->select($this->deadOrder());

        parent::testAclHasAccess();
    }

    #[DataFixture('MageTips_Odoo::Test/Integration/_files/dead_order.php')]
    public function testSelectedDeadOrdersAreQueuedAgain(): void
    {
        $this->select($this->deadOrder());

        $this->dispatch($this->uri);

        $this->assertRedirect($this->stringContains('magetips_odoo/log'));
        $this->assertSame(MessageLogInterface::PENDING, $this->orderStatus());
    }

    private function select(MessageLogInterface $order): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setParams([
            'namespace' => 'magetips_odoo_log_listing',
            'selected' => [$order->getEntityId()],
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $publisher = $this->_objectManager->get(FakeOrderExportPublisher::class);
        $publisher->reset();
        $this->_objectManager->addSharedInstance($publisher, OrderExportPublisher::class);
    }

    private function deadOrder(): MessageLogInterface
    {
        return $this->_objectManager->create(MessageLogRepositoryInterface::class)->getByOrderId(601);
    }

    private function orderStatus(): ?string
    {
        return $this->_objectManager->create(MessageLogRepositoryInterface::class)->getByOrderId(601)->getStatus();
    }
}
