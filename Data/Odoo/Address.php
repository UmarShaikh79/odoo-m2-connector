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

namespace MageTips\Odoo\Data\Odoo;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * Address of an Odoo partner.
 *
 * @since 1.0.0
 */
class Address extends AbstractSimpleObject
{
    private const NAME = 'name';
    private const STREET = 'street';
    private const STREET2 = 'street2';
    private const ZIP = 'zip';
    private const CITY = 'city';
    private const COUNTRY_ID = 'country_id';
    private const STATE_ID = 'state_id';
    private const PHONE = 'phone';

    /**
     * Get the contact name.
     *
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->_get(self::NAME);
    }

    /**
     * Set the contact name.
     *
     * @param string|null $name
     * @return void
     */
    public function setName(?string $name): void
    {
        $this->setData(self::NAME, $name);
    }

    /**
     * Get the first street line.
     *
     * @return string|null
     */
    public function getStreet(): ?string
    {
        return $this->_get(self::STREET);
    }

    /**
     * Set the first street line.
     *
     * @param string|null $street
     * @return void
     */
    public function setStreet(?string $street): void
    {
        $this->setData(self::STREET, $street);
    }

    /**
     * Get the other street lines.
     *
     * @return string|null
     */
    public function getStreet2(): ?string
    {
        return $this->_get(self::STREET2);
    }

    /**
     * Set the other street lines.
     *
     * @param string|null $street2
     * @return void
     */
    public function setStreet2(?string $street2): void
    {
        $this->setData(self::STREET2, $street2);
    }

    /**
     * Get the postcode.
     *
     * @return string|null
     */
    public function getZip(): ?string
    {
        return $this->_get(self::ZIP);
    }

    /**
     * Set the postcode.
     *
     * @param string|null $zip
     * @return void
     */
    public function setZip(?string $zip): void
    {
        $this->setData(self::ZIP, $zip);
    }

    /**
     * Get the city.
     *
     * @return string|null
     */
    public function getCity(): ?string
    {
        return $this->_get(self::CITY);
    }

    /**
     * Set the city.
     *
     * @param string|null $city
     * @return void
     */
    public function setCity(?string $city): void
    {
        $this->setData(self::CITY, $city);
    }

    /**
     * Get the Odoo country ID.
     *
     * @return int|null
     */
    public function getCountryId(): ?int
    {
        return $this->_get(self::COUNTRY_ID);
    }

    /**
     * Set the Odoo country ID.
     *
     * @param int|null $countryId
     * @return void
     */
    public function setCountryId(?int $countryId): void
    {
        $this->setData(self::COUNTRY_ID, $countryId);
    }

    /**
     * Get the Odoo state ID.
     *
     * @return int|null
     */
    public function getStateId(): ?int
    {
        return $this->_get(self::STATE_ID);
    }

    /**
     * Set the Odoo state ID.
     *
     * @param int|null $stateId
     * @return void
     */
    public function setStateId(?int $stateId): void
    {
        $this->setData(self::STATE_ID, $stateId);
    }

    /**
     * Get the phone number.
     *
     * @return string|null
     */
    public function getPhone(): ?string
    {
        return $this->_get(self::PHONE);
    }

    /**
     * Set the phone number.
     *
     * @param string|null $phone
     * @return void
     */
    public function setPhone(?string $phone): void
    {
        $this->setData(self::PHONE, $phone);
    }
}
