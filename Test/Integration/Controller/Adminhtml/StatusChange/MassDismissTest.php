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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\StatusChange;

use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * Integration tests: MassDismiss controller and its permission.
 *
 * @magentoAppArea adminhtml
 */
class MassDismissTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageTips_Odoo::status_review';

    /** @var string */
    protected $uri = 'backend/magetips_odoo/statusChange/massDismiss';

    /** @var string */
    protected $httpMethod = Http::METHOD_POST;

    /**
     * @magentoDbIsolation enabled
     */
    public function testHeldChangeIsDismissed(): void
    {
        $resource = $this->_objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $table = $resource->getTableName('magetips_odoo_status_change');
        $connection->insert($table, [
            'order_id' => 1,
            'increment_id' => '100000001',
            'odoo_order_id' => 55,
            'situation' => 'cancelled',
            'result' => 'hold',
        ]);
        $id = (int)$connection->lastInsertId($table);
        $connection->insert($table, [
            'order_id' => 2,
            'increment_id' => '100000002',
            'odoo_order_id' => 56,
            'situation' => 'cancelled',
            'result' => 'hold',
        ]);
        $other = (int)$connection->lastInsertId($table);
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'selected' => [$id],
            'namespace' => 'magetips_odoo_status_change_listing',
        ]);

        $this->dispatch($this->uri);

        $row = $connection->fetchRow($connection->select()->from($table)->where('entity_id = ?', $id));
        $this->assertSame('dismissed', $row['result']);
        $this->assertNotEmpty($row['reviewed_by']);
        $untouched = $connection->fetchRow($connection->select()->from($table)->where('entity_id = ?', $other));
        $this->assertSame('hold', $untouched['result']);
    }
}
