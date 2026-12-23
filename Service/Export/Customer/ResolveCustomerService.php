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

namespace MageTips\Odoo\Service\Export\Customer;

use Magento\Framework\Lock\LockManagerInterface;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Data\Odoo\CustomerIds;
use MageTips\Odoo\Data\Odoo\PartnerMatch;
use MageTips\Odoo\Exception\CustomerException;
use MageTips\Odoo\Exception\CustomerLockException;
use MageTips\Odoo\Mapper\Customer\AddressMapper;
use MageTips\Odoo\Mapper\Customer\AddressPayloadMapper;
use MageTips\Odoo\Mapper\Customer\PartnerMatchMapper;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds or creates the Odoo customer of an order.
 *
 * The customer is matched by email. Billing and delivery addresses are contacts below the customer;
 * an identical contact is reused. Existing Odoo data is never overwritten.
 *
 * @since 1.0.0
 */
class ResolveCustomerService
{
    private const LOCK_PREFIX = 'magetips_odoo_customer_';
    private const LOCK_TIMEOUT = 30;
    private const COMPARED_FIELDS = ['name', 'street', 'street2', 'zip', 'city', 'country_id', 'state_id', 'phone'];

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Mapper\Customer\AddressMapper */
    private $addressMapper;

    /** @var \MageTips\Odoo\Mapper\Customer\AddressPayloadMapper */
    private $payloadMapper;

    /** @var \Magento\Framework\Lock\LockManagerInterface */
    private $lockManager;

    /** @var \MageTips\Odoo\Service\Mapping\ApplyMappingsService */
    private $applyMappings;

    /** @var \MageTips\Odoo\Mapper\Customer\PartnerMatchMapper */
    private $matchMapper;

    /**
     * @param OdooClient $odoo
     * @param AddressMapper $addressMapper
     * @param AddressPayloadMapper $payloadMapper
     * @param LockManagerInterface $lockManager
     * @param PartnerMatchMapper $matchMapper
     * @param ApplyMappingsService $applyMappings
     */
    public function __construct(
        OdooClient $odoo,
        AddressMapper $addressMapper,
        AddressPayloadMapper $payloadMapper,
        LockManagerInterface $lockManager,
        PartnerMatchMapper $matchMapper,
        ApplyMappingsService $applyMappings
    ) {
        $this->odoo = $odoo;
        $this->addressMapper = $addressMapper;
        $this->payloadMapper = $payloadMapper;
        $this->lockManager = $lockManager;
        $this->matchMapper = $matchMapper;
        $this->applyMappings = $applyMappings;
    }

    /**
     * Get the Odoo partner IDs for the order.
     *
     * @param OrderInterface $order
     * @return CustomerIds
     * @throws CustomerException
     * @throws CustomerLockException
     */
    public function execute(OrderInterface $order): CustomerIds
    {
        $email = (string)$order->getCustomerEmail();
        if (empty($email)) {
            throw new CustomerException(__('Order has no customer email'));
        }

        // One consumer at a time per email, so that two orders cannot both create the customer.
        $lock = self::LOCK_PREFIX . hash('sha256', strtolower($email));
        if (!$this->lockManager->lock($lock, self::LOCK_TIMEOUT)) {
            throw new CustomerLockException(__('Another order of this customer is being exported'));
        }

        try {
            return $this->resolve($order, $email);
        } finally {
            $this->lockManager->unlock($lock);
        }
    }

    /**
     * Find or create the customer and its contacts.
     *
     * @param OrderInterface $order
     * @param string $email
     * @return CustomerIds
     */
    private function resolve(OrderInterface $order, string $email): CustomerIds
    {
        $billing = $order->getBillingAddress();
        // Virtual orders have no delivery address.
        $delivery = $this->deliveryAddress($order);
        // Read first: a missing required value must not leave a new customer behind.
        $billingExtra = $this->addressExtra(MappingInterface::BILLING_ADDRESS, $order, $billing);
        $shippingExtra = $this->addressExtra(MappingInterface::SHIPPING_ADDRESS, $order, $delivery);
        $match = $this->partner($order, $email, $billing);
        $partnerId = $match->getPartnerId();
        $accountId = $match->getAccountId();
        $invoiceId = $billing
            ? $this->contact($accountId, 'invoice', $billing, $billingExtra)
            : $partnerId;
        $shippingId = $delivery
            ? $this->contact($accountId, 'delivery', $delivery, $shippingExtra)
            : $invoiceId;

        $customerIds = new CustomerIds();
        $customerIds->setPartnerId($partnerId);
        $customerIds->setInvoiceId($invoiceId);
        $customerIds->setShippingId($shippingId);

        return $customerIds;
    }

    /**
     * Find the customer by email, or create it.
     *
     * A contact of a company comes first, so that a business buyer's order stays on the company account.
     *
     * @param OrderInterface $order
     * @param string $email
     * @param OrderAddressInterface|null $billing
     * @return PartnerMatch
     */
    private function partner(OrderInterface $order, string $email, ?OrderAddressInterface $billing): PartnerMatch
    {
        // "=ilike" ignores capitals.
        $pattern = $this->escapePattern($email);
        $companyContact = $this->findCompanyContact($pattern);
        if ($companyContact) {
            $this->updatePartner($order, $companyContact->getPartnerId());

            return $companyContact;
        }

        $partnerId = $this->find([['email', '=ilike', $pattern], ['parent_id', '=', false]]);
        if ($partnerId) {
            $this->updatePartner($order, $partnerId);

            return $this->matchMapper->map($partnerId, $partnerId);
        }

        $values = $billing ? $this->addressValues($billing) : [];
        $name = trim($order->getCustomerFirstname() . ' ' . $order->getCustomerLastname());
        if (empty($name)) {
            $name = $values['name'] ?? $email;
        }

        $mapped = $this->applyMappings->execute(MappingInterface::CUSTOMER, $order, true);
        $newId = $this->create(array_merge(['name' => $name, 'email' => $email] + $values, $mapped));

        return $this->matchMapper->map($newId, $newId);
    }

    /**
     * Write the mappings that are meant for existing customers. Without any, nothing is changed in Odoo.
     *
     * @param OrderInterface $order
     * @param int $partnerId
     * @return void
     */
    private function updatePartner(OrderInterface $order, int $partnerId): void
    {
        $values = $this->applyMappings->execute(MappingInterface::CUSTOMER, $order, false);
        if (empty($values)) {
            return;
        }

        $this->odoo->call('res.partner', 'write', ['ids' => [$partnerId], 'vals' => $values]);
    }

    /**
     * Find a person listed under a company with this email.
     *
     * @param string $pattern Escaped email
     * @return PartnerMatch|null
     */
    private function findCompanyContact(string $pattern): ?PartnerMatch
    {
        $records = $this->odoo->call('res.partner', 'search_read', [
            'domain' => [['email', '=ilike', $pattern], ['parent_id', '!=', false], ['type', '=', 'contact']],
            'fields' => ['parent_id'],
            'limit' => 1,
        ]);
        if (empty($records)) {
            return null;
        }

        return $this->matchMapper->map((int)$records[0]['id'], (int)$records[0]['parent_id'][0]);
    }

    /**
     * Take "_" and "%" literally, so that they cannot match another customer's address.
     *
     * @param string $value
     * @return string
     */
    private function escapePattern(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
    }

    /**
     * Find or create an address contact.
     *
     * @param int $partnerId
     * @param string $type
     * @param OrderAddressInterface $address
     * @param array $extra Mapped values, only written to a new contact
     * @return int
     */
    private function contact(int $partnerId, string $type, OrderAddressInterface $address, array $extra): int
    {
        $values = $this->addressValues($address);
        $domain = [['parent_id', '=', $partnerId], ['type', '=', $type]];
        foreach (self::COMPARED_FIELDS as $field) {
            $domain[] = [$field, '=', $values[$field]];
        }

        $contactId = $this->find($domain);
        if ($contactId) {
            return $contactId;
        }

        return $this->create(['parent_id' => $partnerId, 'type' => $type] + $values + $extra);
    }

    /**
     * Get the mapped values of an address.
     *
     * @param string $entityType
     * @param OrderInterface $order
     * @param OrderAddressInterface|null $address
     * @return array
     */
    private function addressExtra(string $entityType, OrderInterface $order, ?OrderAddressInterface $address): array
    {
        if (!$address) {
            return [];
        }

        return $this->applyMappings->execute($entityType, $order, true, $address);
    }

    /**
     * Get the partner values of an address, looking up its country and state in Odoo.
     *
     * @param OrderAddressInterface $address
     * @return array
     */
    private function addressValues(OrderAddressInterface $address): array
    {
        $countryId = $this->find([['code', '=', (string)$address->getCountryId()]], 'res.country');
        $stateId = $this->stateId($address, $countryId);
        $mapped = $this->addressMapper->map($address, $countryId, $stateId);

        return $this->payloadMapper->map($mapped);
    }

    /**
     * Get the Odoo state ID, or 0.
     *
     * @param OrderAddressInterface $address
     * @param int $countryId
     * @return int
     */
    private function stateId(OrderAddressInterface $address, int $countryId): int
    {
        $code = (string)$address->getRegionCode();
        if (!$countryId) {
            return 0;
        }

        if (empty($code)) {
            return 0;
        }

        return $this->find([['country_id', '=', $countryId], ['code', '=', $code]], 'res.country.state');
    }

    /**
     * Get the delivery address of the order.
     *
     * @param OrderInterface $order
     * @return OrderAddressInterface|null
     */
    private function deliveryAddress(OrderInterface $order): ?OrderAddressInterface
    {
        $assignments = $order->getExtensionAttributes()?->getShippingAssignments();
        if (empty($assignments)) {
            return null;
        }

        return $assignments[0]->getShipping()->getAddress();
    }

    /**
     * Get the ID of the first matching record, or 0.
     *
     * @param array $domain
     * @param string $model
     * @return int
     */
    private function find(array $domain, string $model = 'res.partner'): int
    {
        $ids = $this->odoo->call($model, 'search', ['domain' => $domain, 'limit' => 1]);

        return (int)($ids[0] ?? 0);
    }

    /**
     * Create a partner.
     *
     * @param array $values
     * @return int
     */
    private function create(array $values): int
    {
        $ids = $this->odoo->call('res.partner', 'create', ['vals_list' => [$values]]);

        return (int)$ids[0];
    }
}
