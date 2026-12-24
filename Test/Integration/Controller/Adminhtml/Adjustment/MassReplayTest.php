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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\Adjustment;

use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface as Queue;
use MageTips\Odoo\Data\Adjustment;
use MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher;
use MageTips\Odoo\Test\Integration\Fake\FakeAdjustmentExportPublisher;

/**
 * Replay of the rows selected in the refund log.
 */
#[DbIsolation(true)]
class MassReplayTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageTips_Odoo::log_replay';

    /** @var string */
    protected $uri = 'backend/magetips_odoo/adjustment/massReplay';

    /** @var string */
    protected $httpMethod = 'POST';

    public function testSelectedDeadRowIsQueuedAgain(): void
    {
        $id = $this->deadRow();
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setParams(['selected' => [$id]]);

        $this->dispatch($this->uri);

        $this->assertRedirect($this->stringContains('magetips_odoo/adjustment'));
        $this->assertSame([$id], $this->_objectManager->get(FakeAdjustmentExportPublisher::class)->getPublished());
    }

    protected function setUp(): void
    {
        parent::setUp();
        $publisher = $this->_objectManager->get(FakeAdjustmentExportPublisher::class);
        $publisher->reset();
        $this->_objectManager->addSharedInstance($publisher, AdjustmentExportPublisher::class);
    }

    private function deadRow(): int
    {
        $repository = $this->_objectManager->create(Queue::class);
        $adjustment = new Adjustment();
        $adjustment->setType(Queue::CREDITMEMO);
        $adjustment->setSourceId(1);
        $adjustment->setOrderId(1);
        $adjustment->setReference('CM1');
        $adjustment->setStateKey('created');
        $id = $repository->register($adjustment);
        $repository->claim($id, 10);
        $repository->finish($id, Queue::DEAD, 'x');

        return $id;
    }
}
