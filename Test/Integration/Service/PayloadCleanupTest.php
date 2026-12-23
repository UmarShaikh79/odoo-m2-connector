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
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Service\Payload\CleanupPayloadService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Stored payloads are deleted after the configured number of days.
 */
#[DbIsolation(true)]
class PayloadCleanupTest extends AbstractOdooTestCase
{
    #[Config('magetips_odoo/payload/retention_days', '10', 'store', 'default')]
    #[DataFixture('MageTips_Odoo::Test/Integration/_files/payload_logs.php')]
    public function testOnlyOldPayloadsAreDeleted(): void
    {
        $this->assertSame(1, $this->objectManager->create(CleanupPayloadService::class)->execute());
        $this->assertSame(1, $this->countRows('magetips_odoo_payload_log'));
    }

    #[Config('magetips_odoo/payload/retention_days', '10', 'store', 'default')]
    public function testBacklogLargerThanOneBatchIsDeletedCompletely(): void
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $old = [
            'direction' => 'export',
            'entity_type' => 'order',
            'reference' => 'OLD',
            'created_at' => gmdate('Y-m-d H:i:s', time() - 20 * 86400),
        ];
        $resource->getConnection()->insertMultiple(
            $resource->getTableName('magetips_odoo_payload_log'),
            array_fill(0, 2500, $old)
        );

        $this->assertSame(2500, $this->objectManager->create(CleanupPayloadService::class)->execute());
        $this->assertSame(0, $this->countRows('magetips_odoo_payload_log'));
    }
}
