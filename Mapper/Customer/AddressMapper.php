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

namespace MageTips\Odoo\Mapper\Customer;

use Magento\Sales\Api\Data\OrderAddressInterface;
use MageTips\Odoo\Data\Odoo\Address;

/**
 * Maps a Magento order address to Odoo partner fields.
 *
 * @since 1.0.0
 */
class AddressMapper
{
    /**
     * Map the address.
     *
     * @param OrderAddressInterface $address
     * @param int $countryId Odoo country ID, 0 if unknown
     * @param int $stateId Odoo state ID, 0 if unknown
     * @return Address
     */
    public function map(OrderAddressInterface $address, int $countryId, int $stateId): Address
    {
        $street = array_values((array)$address->getStreet());
        $extraStreet = array_filter(array_slice($street, 1));

        $result = new Address();
        $result->setName($this->name($address));
        $result->setStreet($this->orNull((string)($street[0] ?? '')));
        $result->setStreet2($this->orNull(implode(', ', $extraStreet)));
        $result->setZip($this->orNull((string)$address->getPostcode()));
        $result->setCity($this->orNull((string)$address->getCity()));
        $result->setCountryId($countryId ?: null);
        $result->setStateId($stateId ?: null);
        $result->setPhone($this->orNull((string)$address->getTelephone()));

        return $result;
    }

    /**
     * Get the contact name, with the company in front if there is one.
     *
     * @param OrderAddressInterface $address
     * @return string
     */
    private function name(OrderAddressInterface $address): string
    {
        $person = trim($address->getFirstname() . ' ' . $address->getLastname());
        $company = trim((string)$address->getCompany());
        if (empty($company)) {
            return $person;
        }

        return $company . ', ' . $person;
    }

    /**
     * Treat an empty text as no value.
     *
     * @param string $value
     * @return string|null
     */
    private function orNull(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
