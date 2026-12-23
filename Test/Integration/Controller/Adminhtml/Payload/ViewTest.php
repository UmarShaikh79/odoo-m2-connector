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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\Payload;

use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageTips\Odoo\Api\Data\PayloadLogInterfaceFactory;
use MageTips\Odoo\Api\PayloadLogRepositoryInterface;

/**
 * Page of one stored payload.
 */
#[DbIsolation(true)]
class ViewTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageTips_Odoo::payload';

    /** @var string */
    protected $uri = 'backend/magetips_odoo/payload/view';

    public function testPayloadIsShownEscaped(): void
    {
        $record = $this->_objectManager->create(PayloadLogInterfaceFactory::class)->create();
        $record->setDirection('export');
        $record->setEntityType('order');
        $record->setReference('<b>IT-1</b>');
        $record->setPayload('{"client_order_ref":"IT-1"}');
        $saved = $this->_objectManager->create(PayloadLogRepositoryInterface::class)->save($record);

        $this->dispatch($this->uri . '/id/' . $saved->getEntityId());

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('&lt;b&gt;IT-1&lt;/b&gt;', $body);
        $this->assertStringContainsString('client_order_ref', $body);
        $this->assertStringContainsString('class="odoo-values"', $body);
        $this->assertStringContainsString('<summary>Raw JSON</summary>', $body);
    }

    public function testMissingPayloadIsReported(): void
    {
        $this->dispatch($this->uri . '/id/999999');

        $this->assertRedirect($this->stringContains('magetips_odoo/payload'));
        $this->assertSessionMessages(
            $this->equalTo(['This payload does not exist any more.']),
            MessageInterface::TYPE_ERROR
        );
    }
}
