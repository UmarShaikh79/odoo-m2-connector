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

namespace MageTips\Odoo\Mapper\Order;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Odoo\OrderLine;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;

/**
 * Maps an order item to an Odoo order line.
 *
 * @since 1.0.0
 */
class ProductLineMapper
{
    /** @var \MageTips\Odoo\Service\Odoo\GetProductIdService */
    private $getProductId;

    /** @var \MageTips\Odoo\Service\Odoo\GetTaxService */
    private $getTax;

    /** @var \MageTips\Odoo\Service\Mapping\ApplyMappingsService */
    private $applyMappings;

    /**
     * @param GetProductIdService $getProductId
     * @param GetTaxService $getTax
     * @param ApplyMappingsService $applyMappings
     */
    public function __construct(
        GetProductIdService $getProductId,
        GetTaxService $getTax,
        ApplyMappingsService $applyMappings
    ) {
        $this->getProductId = $getProductId;
        $this->getTax = $getTax;
        $this->applyMappings = $applyMappings;
    }

    /**
     * Map one item.
     *
     * @param OrderInterface $order
     * @param OrderItemInterface $item
     * @param float $taxPercent
     * @return OrderLine
     */
    public function map(OrderInterface $order, OrderItemInterface $item, float $taxPercent): OrderLine
    {
        $productId = $this->getProductId->execute((string)$item->getSku());
        $taxes = $this->getTax->commandFor($taxPercent);

        $extra = $this->applyMappings->execute(MappingInterface::ORDER_LINE, $order, true, $item);

        $orderLine = new OrderLine();
        $orderLine->setProductId($productId);
        $orderLine->setName((string)$item->getName());
        $orderLine->setQuantity((float)$item->getQtyOrdered());
        $orderLine->setPriceUnit((float)$item->getPrice());
        $orderLine->setTaxIds($taxes);
        $orderLine->setExtraValues($extra);

        return $orderLine;
    }
}
