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
use MageTips\Odoo\Service\Export\Order\ReplayOrderService;
use MageTips\Odoo\Test\Integration\Fake\FakeOrderExportPublisher;

/**
 * Replay of one dead order.
 */
#[DbIsolation(true)]
class ReplayTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageTips_Odoo::log_replay';

    /** @var string */
    protected $uri = 'backend/magetips_odoo/log/replay';

    #[DataFixture('MageTips_Odoo::Test/Integration/_files/dead_order.php')]
    public function testDeadOrderIsQueuedAgain(): void
    {
        $id = $this->deadOrder()->getEntityId();

        $this->dispatch($this->uri . '/id/' . $id);

        $this->assertRedirect($this->stringContains('magetips_odoo/log'));
        $this->assertSame(MessageLogInterface::PENDING, $this->orderStatus());
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_ERROR);
    }

    public function testMissingEntryIsReported(): void
    {
        $this->dispatch($this->uri . '/id/999999');

        $this->assertSessionMessages($this->equalTo(['Log entry not found.']), MessageInterface::TYPE_ERROR);
    }

    #[DataFixture('MageTips_Odoo::Test/Integration/_files/dead_order.php')]
    public function testDatabaseProblemIsReportedNotThrown(): void
    {
        $replayer = $this->createStub(ReplayOrderService::class);
        $replayer->method('replay')->willThrowException(new \RuntimeException('db gone'));
        $this->_objectManager->addSharedInstance($replayer, ReplayOrderService::class);

        $this->dispatch($this->uri . '/id/' . $this->deadOrder()->getEntityId());

        $this->assertRedirect($this->stringContains('magetips_odoo/log'));
        $this->assertSessionMessages(
            $this->equalTo(['The order could not be replayed. See the Odoo log.']),
            MessageInterface::TYPE_ERROR
        );
        $this->_objectManager->removeSharedInstance(ReplayOrderService::class);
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
