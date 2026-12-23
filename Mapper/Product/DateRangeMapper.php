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

namespace MageTips\Odoo\Mapper\Product;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Turns a store date into the UTC time Odoo stores.
 *
 * @since 1.0.0
 */
class DateRangeMapper
{
    /** @var TimezoneInterface */
    private $timezone;

    /**
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        TimezoneInterface $timezone
    ) {
        $this->timezone = $timezone;
    }

    /**
     * Get the first or last moment of a day.
     *
     * @param string|null $date A date of the store, with or without time
     * @param int $storeId
     * @param bool $isEnd The day counts until its last second
     * @return string|null
     */
    public function map(?string $date, int $storeId, bool $isEnd): ?string
    {
        if (!$date) {
            return null;
        }

        $zoneName = $this->timezone->getConfigTimezone(ScopeInterface::SCOPE_STORE, $storeId);
        $zone = new \DateTimeZone($zoneName);
        $time = $isEnd ? ' 23:59:59' : ' 00:00:00';
        $moment = new \DateTimeImmutable(substr($date, 0, 10) . $time, $zone);
        $utc = new \DateTimeZone('UTC');

        return $moment->setTimezone($utc)->format('Y-m-d H:i:s');
    }
}
