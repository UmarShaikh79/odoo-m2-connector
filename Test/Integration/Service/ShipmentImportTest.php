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

use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Mapper\Shipment\ShipmentChangeMapper;
use MageTips\Odoo\Service\Import\Shipment\CreateShipmentService;
use MageTips\Odoo\Service\Import\Shipment\PollShipmentsService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Deliveries from Odoo: poll and create the Magento shipment.
 */
#[DbIsolation(true)]
class ShipmentImportTest extends AbstractOdooTestCase
{
    public function testPollPublishesADelivery(): void
    {
        $this->odoo->answerFrom('delivery');

        $result = $this->objectManager->create(PollShipmentsService::class)->execute();

        $this->assertSame(['published' => 1, 'unchanged' => 0], $result->__toArray());
        $this->assertSame('100000001', $this->inboundPublisher->getPublished()[0]['order_ref']);
    }

    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testDeliveryCreatesOneShipment(): void
    {
        $this->ship('100000001');
        $this->ship('100000001');

        $this->assertCount(1, $this->loadOrder('100000001')->getShipmentsCollection());
        $this->assertSame(InboundLogInterface::APPLIED, $this->shipmentResult()->getStatus());
    }

    public function testUnknownOrderIsSkipped(): void
    {
        $this->ship('NOT-IN-MAGENTO');

        $this->assertSame(InboundLogInterface::SKIPPED, $this->shipmentResult()->getStatus());
    }

    private function ship(string $incrementId): void
    {
        $message = [
            'picking' => 'WH/OUT/1',
            'order_ref' => $incrementId,
            'write_date' => '2026-01-02 10:00:00',
            'items' => [['sku' => 'simple', 'qty' => 2]],
        ];
        $change = $this->objectManager->create(ShipmentChangeMapper::class)->map($message);

        $this->objectManager->create(CreateShipmentService::class)->execute($change, (string)json_encode($message));
    }

    private function shipmentResult(): InboundLogInterface
    {
        return $this->objectManager->create(InboundLogRepositoryInterface::class)
            ->getByReference('shipment', 'WH/OUT/1');
    }
}
