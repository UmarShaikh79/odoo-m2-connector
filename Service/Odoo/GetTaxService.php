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

namespace MageTips\Odoo\Service\Odoo;

use MageTips\Odoo\Exception\TaxException;
use MageTips\Odoo\System\Config;

/**
 * Finds the Odoo sales tax for a Magento tax percentage.
 *
 * @since 1.0.0
 */
class GetTaxService
{
    /** Magento stores amounts in cents, so a rate worked out from them is not exact. */
    private const TOLERANCE = 0.5;

    /**
     * @var array[]|null
     */
    private ?array $taxes = null;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /**
     * @param OdooClient $odoo
     * @param Config $config
     */
    public function __construct(
        OdooClient $odoo,
        Config $config
    ) {
        $this->odoo = $odoo;
        $this->config = $config;
    }

    /**
     * Get the tax_ids value of a line. An empty list means no tax.
     *
     * @param float $percent
     * @return array
     */
    public function commandFor(float $percent): array
    {
        if ($percent < self::TOLERANCE) {
            return [[6, 0, []]];
        }
        foreach ($this->config->getTaxMap() as $rate => $taxId) {
            if (abs($percent - (float)$rate) <= self::TOLERANCE) {
                return [[6, 0, [$taxId]]];
            }
        }
        $taxId = $this->closestTax($percent);
        if ($taxId) {
            return [[6, 0, [$taxId]]];
        }

        throw new TaxException(__(
            'No Odoo sales tax (tax-excluded) for %1%. Create it in Odoo or set the tax mapping.',
            round($percent, 2)
        ));
    }

    /**
     * Get the ID of the sales tax closest to the rate, or 0 if none is close enough.
     *
     * @param float $percent
     * @return int
     */
    private function closestTax(float $percent): int
    {
        $bestId = 0;
        $bestDifference = self::TOLERANCE;
        foreach ($this->load() as $tax) {
            // Prices are sent without tax, so taxes that are included in the price cannot be used.
            if ($tax['price_include']) {
                continue;
            }

            $difference = abs($percent - (float)$tax['amount']);
            // Among equally close taxes the first one is kept.
            if (!$this->isCloser($difference, $bestDifference, $bestId)) {
                continue;
            }

            $bestId = (int)$tax['id'];
            $bestDifference = $difference;
        }

        return $bestId;
    }

    /**
     * Load the Odoo sales taxes once.
     *
     * @return array
     */
    private function load(): array
    {
        return $this->taxes ??= $this->odoo->call('account.tax', 'search_read', [
            'domain' => [['type_tax_use', '=', 'sale'], ['amount_type', '=', 'percent']],
            'fields' => ['amount', 'price_include'],
        ]);
    }

    /**
     * Is a tax with this difference better than the best one so far?
     *
     * @param float $difference
     * @param float $bestDifference
     * @param int $bestId 0 while nothing was found
     * @return bool
     */
    private function isCloser(float $difference, float $bestDifference, int $bestId): bool
    {
        if ($difference < $bestDifference) {
            return true;
        }

        if ($bestId) {
            return false;
        }

        return $difference === $bestDifference;
    }
}
