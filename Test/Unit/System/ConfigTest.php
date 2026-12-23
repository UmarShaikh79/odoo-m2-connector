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

namespace MageTips\Odoo\Test\Unit\System;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageTips\Odoo\System\Config;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Unit tests: Config.
 */
class ConfigTest extends TestCase
{
    /**
     * Settings holding the given values, read in the current store 3.
     *
     * @param array $values Path => value
     * @param bool $storeMissing
     * @return Config
     */
    private function config(array $values, bool $storeMissing = false): Config
    {
        $scope = $this->createStub(ScopeConfigInterface::class);
        $scope->method('getValue')->willReturnCallback(
            static fn (string $path, string $type = 'default', ?int $storeId = null)
                => $values[$storeId ?? 0][$path] ?? null
        );
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $stores = $this->createStub(StoreManagerInterface::class);
        if ($storeMissing) {
            $stores->method('getStore')->willThrowException(new NoSuchEntityException());
        } else {
            $stores->method('getStore')->willReturn($store);
        }

        return new Config(
            $scope,
            $stores,
            $this->createStub(EncryptorInterface::class),
            $this->createStub(LoggerInterface::class)
        );
    }

    public function testCurrentStoreIsUsedUnlessOneIsGiven(): void
    {
        $config = $this->config([
            3 => [Config::XML_PATH_BASE_URI => 'https://current.test/'],
            5 => [Config::XML_PATH_BASE_URI => 'https://five.test'],
        ]);

        $this->assertSame('https://current.test', $config->getBaseUri());
        $this->assertSame('https://five.test', $config->getBaseUri(5));
    }

    public function testEmptySettingsGiveDefaults(): void
    {
        $config = $this->config([]);

        $this->assertFalse($config->isEnabled());
        $this->assertSame('SHIPPING', $config->getShippingSku());
        $this->assertSame([60, 300, 900, 3600], $config->getRetryDelays());
        $this->assertSame([], $config->getTaxMap());
    }

    public function testListsAreParsed(): void
    {
        $config = $this->config([3 => [
            Config::XML_PATH_RETRY_DELAYS => '10, 20,x',
            Config::XML_PATH_TAX_MAP => '19:5, 7:6,bad',
        ]]);

        $this->assertSame([10, 20], $config->getRetryDelays());
        $this->assertSame(['19' => 5, '7' => 6], $config->getTaxMap());
    }

    public function testSingleValueWithoutCommaWorks(): void
    {
        $config = $this->config([3 => [
            Config::XML_PATH_RETRY_DELAYS => '30',
            Config::XML_PATH_TAX_MAP => '19:5',
        ]]);

        $this->assertSame([30], $config->getRetryDelays());
        $this->assertSame(['19' => 5], $config->getTaxMap());
    }

    public function testUnusableValueIsIgnored(): void
    {
        $config = $this->config([3 => [
            Config::XML_PATH_RETRY_DELAYS => 'abc',
            Config::XML_PATH_TAX_MAP => '19',
        ]]);

        $this->assertSame([60, 300, 900, 3600], $config->getRetryDelays());
        $this->assertSame([], $config->getTaxMap());
    }

    public function testDefaultSettingsAreUsedWhenTheStoreIsMissing(): void
    {
        $config = $this->config([0 => [Config::XML_PATH_BASE_URI => 'https://default.test']], true);

        $this->assertSame('https://default.test', $config->getBaseUri());
    }
}
