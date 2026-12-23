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
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Service\Import\InboundResultService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Saving an import result twice keeps one row and moves its update date.
 */
#[DbIsolation(true)]
class InboundResultTest extends AbstractOdooTestCase
{
    public function testSecondResultUpdatesTheRowAndItsDate(): void
    {
        $results = $this->objectManager->create(InboundResultService::class);
        $results->record('stock', 'IT-SKU', InboundLogInterface::FAILED, '2026-01-01 00:00:00', 'first');
        $this->backdate('IT-SKU');

        $results->record('stock', 'IT-SKU', InboundLogInterface::APPLIED, '2026-01-02 00:00:00', 'second');

        $record = $this->objectManager->create(InboundLogRepositoryInterface::class)
            ->getByReference('stock', 'IT-SKU');
        $this->assertSame(1, $this->countRows('magetips_odoo_inbound_log'));
        $this->assertSame(2, $record->getAttempts());
        $this->assertGreaterThan('2001-01-01 00:00:00', $record->getUpdatedAt());
    }

    private function backdate(string $ref): void
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('magetips_odoo_inbound_log'),
            ['updated_at' => '2000-01-01 00:00:00'],
            ['ref = ?' => $ref]
        );
    }
}
