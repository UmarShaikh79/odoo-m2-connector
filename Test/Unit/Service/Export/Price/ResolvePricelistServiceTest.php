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

namespace MageTips\Odoo\Test\Unit\Service\Export\Price;

use Magento\Framework\Lock\LockManagerInterface;
use MageTips\Odoo\Exception\CurrencyException;
use MageTips\Odoo\Service\Export\Price\ResolveCurrencyService;
use MageTips\Odoo\Service\Export\Price\ResolvePricelistService;
use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ResolvePricelistService and ResolveCurrencyService.
 */
class ResolvePricelistServiceTest extends TestCase
{
    /** @var string[] */
    private array $calls = [];

    public function testExistingPricelistIsUsed(): void
    {
        $service = $this->service(['res.currency.search' => [1], 'product.pricelist.search' => [3]]);

        $this->assertSame(3, $service->execute('EUR'));
        $this->assertNotContains('product.pricelist.create', $this->calls);
    }

    public function testMissingPricelistIsCreatedOnce(): void
    {
        $service = $this->service([
            'res.currency.search' => [1],
            'product.pricelist.search' => [],
            'product.pricelist.create' => [8],
        ]);

        $this->assertSame(8, $service->execute('EUR'));
    }

    public function testLookingUpCreatesNothing(): void
    {
        $service = $this->service(['res.currency.search' => [1], 'product.pricelist.search' => []]);

        $this->assertSame(0, $service->find('EUR'));
        $this->assertNotContains('product.pricelist.create', $this->calls);
    }

    public function testInactiveCurrencyStops(): void
    {
        $this->expectException(CurrencyException::class);

        $this->service(['res.currency.search' => []])->execute('EUR');
    }

    private function service(array $answers): ResolvePricelistService
    {
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(function (string $model, string $method) use ($answers): array {
            $this->calls[] = $model . '.' . $method;

            return $answers[$model . '.' . $method];
        });

        $manager = $this->createStub(LockManagerInterface::class);
        $manager->method('lock')->willReturn(true);
        $lock = new LockService($manager);

        return new ResolvePricelistService($lock, $odoo, new ResolveCurrencyService($odoo));
    }
}
