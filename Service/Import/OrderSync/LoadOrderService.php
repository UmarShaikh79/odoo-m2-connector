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

namespace MageTips\Odoo\Service\Import\OrderSync;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;

/**
 * Reads an order as it is now.
 *
 * @since 1.0.0
 */
class LoadOrderService
{
    /** @var \Magento\Sales\Model\OrderFactory */
    private $orderFactory;

    /** @var \Magento\Sales\Model\ResourceModel\Order */
    private $orderResource;

    /**
     * @param \Magento\Sales\Model\OrderFactory $orderFactory
     * @param \Magento\Sales\Model\ResourceModel\OrderResource $orderResource
     */
    public function __construct(
        OrderFactory $orderFactory,
        OrderResource $orderResource
    ) {
        $this->orderFactory = $orderFactory;
        $this->orderResource = $orderResource;
    }

    /**
     * Load the order from the database.
     *
     * The repository keeps orders in memory, so a running consumer would save an old copy over newer changes.
     *
     * @param int $orderId
     * @return Order
     * @throws NoSuchEntityException
     */
    public function execute(int $orderId): Order
    {
        $order = $this->orderFactory->create();
        $this->orderResource->load($order, $orderId);
        if (!$order->getEntityId()) {
            throw new NoSuchEntityException(__('The order %1 does not exist', $orderId));
        }

        return $order;
    }
}
