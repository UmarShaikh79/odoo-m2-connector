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

use Magento\Catalog\Model\Product;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use MageTips\Odoo\Data\Odoo\PriceRule;

/**
 * Turns the prices of a product on one website into pricelist rules.
 *
 * Each website has a pricelist for all customers and one per customer group with own prices.
 *
 * @since 1.0.0
 */
class PriceRulesMapper
{
    /** All pricelists the connector fills with prices start like this. */
    public const PRICELIST_PREFIX = 'Magento prices ';

    /** @var NetPriceMapper */
    private $netPrice;

    /** @var DateRangeMapper */
    private $dateRange;

    /** @var GroupRepositoryInterface */
    private $groupRepository;

    /**
     * @param NetPriceMapper $netPrice
     * @param DateRangeMapper $dateRange
     * @param GroupRepositoryInterface $groupRepository
     */
    public function __construct(
        NetPriceMapper $netPrice,
        DateRangeMapper $dateRange,
        GroupRepositoryInterface $groupRepository
    ) {
        $this->netPrice = $netPrice;
        $this->dateRange = $dateRange;
        $this->groupRepository = $groupRepository;
    }

    /**
     * Map the base, special and tier prices.
     *
     * The base price comes first: of two rules for the same quantity Odoo takes the newer one.
     *
     * @param Product $product Loaded for a store of the website
     * @param WebsiteInterface $website
     * @param int $storeId
     * @param string $currencyCode Base currency of the website
     * @return PriceRule[]
     */
    public function map(Product $product, WebsiteInterface $website, int $storeId, string $currencyCode): array
    {
        $base = (float)$product->getPrice();
        $all = self::PRICELIST_PREFIX . $website->getCode();

        $rules = [$this->createRule($product, $storeId, $all, $currencyCode, $base, 0.0)];
        $special = (float)$product->getSpecialPrice();
        if ($this->isDiscount($special, $base)) {
            $rule = $this->createRule($product, $storeId, $all, $currencyCode, $special, 0.0);
            $from = $product->getSpecialFromDate();
            $to = $product->getSpecialToDate();
            $rule->setDateStart($this->dateRange->map($from, $storeId, false));
            $rule->setDateEnd($this->dateRange->map($to, $storeId, true));
            $rules[] = $rule;
        }

        foreach ((array)$product->getData('tier_price') as $tier) {
            $price = $this->getTierPrice($tier, $base);
            $pricelist = $this->getPricelistName($tier, $all);
            $quantity = (float)$tier['price_qty'];
            $rules[] = $this->createRule($product, $storeId, $pricelist, $currencyCode, $price, $quantity);
        }

        return $rules;
    }

    /**
     * A tier price is a fixed amount or a percentage off the base price.
     *
     * @param array $tier
     * @param float $base
     * @return float
     */
    private function getTierPrice(array $tier, float $base): float
    {
        $percent = (float)($tier['percentage_value'] ?? 0);
        if ($percent > 0) {
            return $base * (100 - $percent) / 100;
        }

        return (float)($tier['website_price'] ?? $tier['price']);
    }

    /**
     * Get the pricelist of a tier price.
     *
     * @param array $tier
     * @param string $all Pricelist for all customers
     * @return string
     */
    private function getPricelistName(array $tier, string $all): string
    {
        if (!empty($tier['all_groups'])) {
            return $all;
        }

        $group = $this->groupRepository->getById((int)$tier['cust_group']);

        return $all . ' - ' . $group->getCode();
    }

    /**
     * Build one rule.
     *
     * @param Product $product
     * @param int $storeId
     * @param string $pricelist
     * @param string $currencyCode
     * @param float $price As entered on the product
     * @param float $quantity
     * @return PriceRule
     */
    private function createRule(
        Product $product,
        int $storeId,
        string $pricelist,
        string $currencyCode,
        float $price,
        float $quantity
    ): PriceRule {
        $rule = new PriceRule();
        $rule->setPricelist($pricelist);
        $rule->setCurrencyCode($currencyCode);
        $rule->setPrice($this->netPrice->map($product, $price, $storeId));
        $rule->setMinQuantity($quantity);

        return $rule;
    }

    /**
     * Is this a real special price below the normal one?
     *
     * @param float $special
     * @param float $base
     * @return bool
     */
    private function isDiscount(float $special, float $base): bool
    {
        if ($special <= 0) {
            return false;
        }

        return $special < $base;
    }
}
