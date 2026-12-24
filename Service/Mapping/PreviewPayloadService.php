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

namespace MageTips\Odoo\Service\Mapping;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use MageTips\Odoo\Exception\OrderExportException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Mapping\PayloadPreview;
use MageTips\Odoo\Data\Odoo\CustomerIds;
use MageTips\Odoo\Mapper\Order\OrderLinesMapper;
use MageTips\Odoo\Mapper\Order\SaleOrderMapper;
use MageTips\Odoo\Mapper\Order\SaleOrderPayloadMapper;
use MageTips\Odoo\Mapper\Payment\TenderLinesMapper;
use MageTips\Odoo\Service\Export\Price\ResolvePricelistService;

/**
 * Builds what an export would send. It only reads: nothing is created or changed in Odoo.
 *
 * @since 1.0.0
 */
class PreviewPayloadService
{
    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orderRepository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder */
    private $criteriaBuilder;

    /** @var \MageTips\Odoo\Mapper\Order\OrderLinesMapper */
    private $linesMapper;

    /** @var \MageTips\Odoo\Mapper\Order\SaleOrderMapper */
    private $saleOrderMapper;

    /** @var \MageTips\Odoo\Mapper\Order\SaleOrderPayloadMapper */
    private $payloadMapper;

    /** @var \MageTips\Odoo\Service\Mapping\ApplyMappingsService */
    private $applyMappings;

    /** @var \MageTips\Odoo\Mapper\Payment\TenderLinesMapper */
    private $tenderLines;

    /** @var \MageTips\Odoo\Service\Export\Price\ResolvePricelistService */
    private $resolvePricelist;

    /**
     * @param OrderRepositoryInterface $orderRepository
     * @param SearchCriteriaBuilder $criteriaBuilder
     * @param OrderLinesMapper $linesMapper
     * @param SaleOrderMapper $saleOrderMapper
     * @param SaleOrderPayloadMapper $payloadMapper
     * @param ApplyMappingsService $applyMappings
     * @param TenderLinesMapper $tenderLines
     * @param ResolvePricelistService $resolvePricelist
     */
    public function __construct(
        OrderRepositoryInterface $orderRepository,
        SearchCriteriaBuilder $criteriaBuilder,
        OrderLinesMapper $linesMapper,
        SaleOrderMapper $saleOrderMapper,
        SaleOrderPayloadMapper $payloadMapper,
        ApplyMappingsService $applyMappings,
        TenderLinesMapper $tenderLines,
        ResolvePricelistService $resolvePricelist
    ) {
        $this->orderRepository = $orderRepository;
        $this->criteriaBuilder = $criteriaBuilder;
        $this->linesMapper = $linesMapper;
        $this->saleOrderMapper = $saleOrderMapper;
        $this->payloadMapper = $payloadMapper;
        $this->applyMappings = $applyMappings;
        $this->tenderLines = $tenderLines;
        $this->resolvePricelist = $resolvePricelist;
    }

    /**
     * Build the preview of one order.
     *
     * @param string $incrementId
     * @return PayloadPreview
     * @throws LocalizedException Unknown order, or anything that would stop the export
     */
    public function execute(string $incrementId): PayloadPreview
    {
        $order = $this->getOrder($incrementId);
        $lines = $this->linesMapper->map($order);
        // The customer is only looked up or created during the export itself.
        $noCustomer = new CustomerIds();
        $saleOrder = $this->saleOrderMapper->map($order, $noCustomer, $lines);
        // A preview creates nothing: the pricelist is shown once an export has made it.
        $saleOrder->setPricelistId($this->resolvePricelist->find((string)$order->getOrderCurrencyCode()) ?: null);
        $later = (string)__('(set during export)');
        $customer = array_fill_keys(['partner_id', 'partner_invoice_id', 'partner_shipping_id'], $later);
        $mapped = $this->applyMappings->execute(MappingInterface::ORDER, $order, true);
        $payload = array_merge($this->payloadMapper->map($saleOrder), $customer, $mapped);
        $name = trim($order->getCustomerFirstname() . ' ' . $order->getCustomerLastname());
        $newCustomer = ['name' => $name, 'email' => (string)$order->getCustomerEmail()];

        $preview = new PayloadPreview();
        $preview->setStoreId((int)$order->getStoreId());
        $preview->setSaleOrder($payload);
        $preview->setNewCustomer(array_merge(
            $newCustomer,
            $this->applyMappings->execute(MappingInterface::CUSTOMER, $order, true)
        ));
        $preview->setExistingCustomer($this->applyMappings->execute(MappingInterface::CUSTOMER, $order, false));

        $preview->setBillingAddress($this->addressValues(
            MappingInterface::BILLING_ADDRESS,
            $order,
            $order->getBillingAddress()
        ));
        $assignments = $order->getExtensionAttributes()?->getShippingAssignments();
        $delivery = $assignments ? $assignments[0]->getShipping()->getAddress() : null;
        $preview->setShippingAddress($this->addressValues(MappingInterface::SHIPPING_ADDRESS, $order, $delivery));

        $line = $this->tenderLines->map($order);
        $preview->setPayment($line ? $line->__toArray() : []);

        return $preview;
    }

    /**
     * Get the mapped values of an address.
     *
     * @param string $entityType
     * @param OrderInterface $order
     * @param object|null $address
     * @return array
     */
    private function addressValues(string $entityType, OrderInterface $order, ?object $address): array
    {
        return $address ? $this->applyMappings->execute($entityType, $order, true, $address) : [];
    }

    /**
     * Find the order by its number.
     *
     * @param string $incrementId
     * @return OrderInterface
     * @throws LocalizedException
     */
    private function getOrder(string $incrementId): OrderInterface
    {
        $this->criteriaBuilder->addFilter(OrderInterface::INCREMENT_ID, $incrementId);
        $criteria = $this->criteriaBuilder->create();
        $orders = $this->orderRepository->getList($criteria)->getItems();
        if (!$orders) {
            throw new OrderExportException(__('There is no order %1', $incrementId));
        }

        return reset($orders);
    }
}
