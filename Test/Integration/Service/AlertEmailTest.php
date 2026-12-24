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
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Mail\Template\TransportBuilderMock;
use MageTips\Odoo\Service\Alert\SendDeadRowAlertService;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests: the alert email, with the real tables and template.
 *
 * @magentoAppArea crontab
 */
class AlertEmailTest extends TestCase
{
    /**
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/magetips_odoo/alerts/enabled 1
     * @magentoConfigFixture default/magetips_odoo/alerts/recipients shop@example.com
     */
    public function testDeadRowsAreListedInOneEmail(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $transportBuilder = $objectManager->get(TransportBuilderMock::class);
        $objectManager->addSharedInstance(
            $transportBuilder,
            \Magento\Framework\Mail\Template\TransportBuilder::class
        );
        $connection = $objectManager->get(ResourceConnection::class)->getConnection();
        $resource = $objectManager->get(ResourceConnection::class);
        $hourAgo = gmdate('Y-m-d H:i:s', time() - 3600);
        $minuteAgo = gmdate('Y-m-d H:i:s', time() - 60);
        $objectManager->get(FlagManager::class)->saveFlag(SendDeadRowAlertService::SINCE_FLAG, $hourAgo);
        $connection->insert($resource->getTableName('magetips_odoo_message_log'), [
            'order_id' => 901,
            'increment_id' => 'ALERT-ORDER-1',
            'status' => 'dead',
            'last_error' => '{"text":"Unknown SKU %1","args":["<b> {{var total}}"]}',
            'updated_at' => $minuteAgo,
        ]);
        $connection->insert($resource->getTableName('magetips_odoo_product_queue'), [
            'product_id' => 902,
            'sku' => 'ALERT-SKU-1',
            'status' => 'success',
            'updated_at' => $minuteAgo,
        ]);

        $reported = $objectManager->create(SendDeadRowAlertService::class)->execute();

        $this->assertSame(1, $reported);
        $message = $transportBuilder->getSentMessage();
        $body = quoted_printable_decode($message->getBody()->bodyToString());
        $this->assertSame('Odoo connector: 1 item(s) need attention', $message->getSubject());
        $this->assertStringContainsString('Showing 1 of 1.', $body);
        $this->assertStringContainsString('ALERT-ORDER-1', $body);
        $this->assertStringContainsString('Unknown SKU &lt;b&gt; &#123;&#123;var total}}', $body);
        $this->assertStringNotContainsString('ALERT-SKU-1', $body);
    }
}
