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

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use MageTips\Odoo\Service\Payload\StorePayloadService;

// One fresh and one 20 days old stored payload.
$objectManager = Bootstrap::getObjectManager();
$store = $objectManager->create(StorePayloadService::class);
foreach (['NEW', 'OLD'] as $reference) {
    $store->execute('export', 'order', $reference, 'sale.order', ['client_order_ref' => $reference]);
}

$resource = $objectManager->get(ResourceConnection::class);
$resource->getConnection()->update(
    $resource->getTableName('magetips_odoo_payload_log'),
    ['created_at' => gmdate('Y-m-d H:i:s', time() - 20 * 86400)],
    ['reference = ?' => 'OLD']
);
