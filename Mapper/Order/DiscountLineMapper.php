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
use MageTips\Odoo\Data\Odoo\OrderLine;
use MageTips\Odoo\Service\Odoo\GetProductIdService;
use MageTips\Odoo\Service\Odoo\GetTaxService;
use MageTips\Odoo\System\Config;

/**
 * Maps the discount of one tax rate to a negative Odoo order line.
 *
 * @since 1.0.0
 */
class DiscountLineMapper
{
    /** @var \MageTips\Odoo\Service\Odoo\GetProductIdService */
    private $getProductId;

    /** @var \MageTips\Odoo\Service\Odoo\GetTaxService */
    private $getTax;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param GetProductIdService $getProductId
     * @param GetTaxService $getTax
     * @param Config $config
     */
    public function __construct(
        GetProductIdService $getProductId,
        GetTaxService $getTax,
        Config $config
    ) {
        $this->getProductId = $getProductId;
        $this->getTax = $getTax;
        $this->config = $config;
    }

    /**
     * Map one discount amount.
     *
     * @param OrderInterface $order
     * @param float $taxPercent
     * @param float $amount Discount without tax, positive
     * @return OrderLine
     */
    public function map(OrderInterface $order, float $taxPercent, float $amount): OrderLine
    {
        $productId = $this->getProductId->execute($this->config->getDiscountSku());
        $name = trim(__('Discount') . ' ' . $order->getDiscountDescription());
        $taxes = $this->getTax->commandFor($taxPercent);

        $orderLine = new OrderLine();
        $orderLine->setProductId($productId);
        $orderLine->setName($name);
        $orderLine->setQuantity(1.0);
        $orderLine->setPriceUnit(-round($amount, 2));
        $orderLine->setTaxIds($taxes);

        return $orderLine;
    }
}
