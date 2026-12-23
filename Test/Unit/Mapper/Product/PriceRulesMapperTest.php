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

namespace MageTips\Odoo\Test\Unit\Mapper\Product;

use Magento\Catalog\Model\Product;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use MageTips\Odoo\Data\Odoo\PriceRule;
use MageTips\Odoo\Mapper\Product\DateRangeMapper;
use MageTips\Odoo\Mapper\Product\NetPriceMapper;
use MageTips\Odoo\Mapper\Product\PriceRulesMapper;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: PriceRulesMapper.
 */
class PriceRulesMapperTest extends TestCase
{
    public function testBaseSpecialAndTierPrices(): void
    {
        $rules = $this->map(8.0, [
            ['all_groups' => 1, 'cust_group' => 0, 'price_qty' => 5, 'price' => 7.0],
            ['all_groups' => 0, 'cust_group' => 2, 'price_qty' => 1, 'price' => 0, 'percentage_value' => 20],
        ]);

        $this->assertSame(
            [
                ['Magento prices base', 10.0, 0.0],
                ['Magento prices base', 8.0, 0.0],
                ['Magento prices base', 7.0, 5.0],
                ['Magento prices base - Wholesale', 8.0, 1.0],
            ],
            array_map(
                fn (PriceRule $rule) => [$rule->getPricelist(), $rule->getPrice(), $rule->getMinQuantity()],
                $rules
            )
        );
        $this->assertSame('utc:2026-01-01', $rules[1]->getDateStart());
    }

    public function testSpecialPriceThatIsNotLowerIsLeftOut(): void
    {
        $this->assertCount(1, $this->map(12.0, []));
    }

    private function map(float $special, array $tiers): array
    {
        $product = $this->createStub(Product::class);
        $product->method('getPrice')->willReturn(10.0);
        $product->method('getSpecialPrice')->willReturn($special);
        $product->method('getSpecialFromDate')->willReturn('2026-01-01');
        $product->method('getData')->willReturn($tiers);
        $net = $this->createStub(NetPriceMapper::class);
        $net->method('map')->willReturnArgument(1);
        $dates = $this->createStub(DateRangeMapper::class);
        $dates->method('map')->willReturnCallback(fn (?string $date) => $date ? 'utc:' . $date : null);
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('Wholesale');
        $groups = $this->createStub(GroupRepositoryInterface::class);
        $groups->method('getById')->willReturn($group);
        $website = $this->createStub(WebsiteInterface::class);
        $website->method('getCode')->willReturn('base');

        return (new PriceRulesMapper($net, $dates, $groups))->map($product, $website, 1, 'EUR');
    }
}
