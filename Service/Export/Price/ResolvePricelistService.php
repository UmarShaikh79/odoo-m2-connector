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

namespace MageTips\Odoo\Service\Export\Price;

use MageTips\Odoo\Service\Odoo\LockService;
use MageTips\Odoo\Exception\CurrencyException;
use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds the Odoo pricelist that gives a sale order its currency.
 *
 * The connector uses its own empty pricelist per currency, so no Odoo price rule changes a Magento price.
 *
 * @since 1.0.0
 */
class ResolvePricelistService
{
    private const NAME = 'Magento %s';

    /** @var LockService */
    private $lock;

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /** @var \MageTips\Odoo\Service\Export\Price\ResolveCurrencyService */
    private $resolveCurrency;

    /**
     * @param LockService $lock
     * @param OdooClient $odoo
     * @param ResolveCurrencyService $resolveCurrency
     */
    public function __construct(
        LockService $lock,
        OdooClient $odoo,
        ResolveCurrencyService $resolveCurrency
    ) {
        $this->lock = $lock;
        $this->odoo = $odoo;
        $this->resolveCurrency = $resolveCurrency;
    }

    /**
     * Get the pricelist that gives orders of a currency their currency, creating it the first time.
     *
     * @param string $code Currency code
     * @return int
     * @throws CurrencyException
     */
    public function execute(string $code): int
    {
        return $this->getOrCreate(sprintf(self::NAME, $code), $code);
    }

    /**
     * Get a pricelist by name, creating it the first time.
     *
     * @param string $name
     * @param string $code Currency code
     * @return int
     * @throws CurrencyException
     */
    public function getOrCreate(string $name, string $code): int
    {
        $currencyId = $this->resolveCurrency->execute($code);
        return $this->search($name, $currencyId)
            ?: $this->lock->execute(LockService::SHARED, fn () => $this->search($name, $currencyId)
                ?: $this->create($name, $currencyId));
    }

    /**
     * Create a price list.
     *
     * @param string $name
     * @param int $currencyId
     * @return int
     */
    private function create(string $name, int $currencyId): int
    {
        $values = ['name' => $name, 'currency_id' => $currencyId];
        $created = $this->odoo->call('product.pricelist', 'create', ['vals_list' => [$values]]);

        return (int)$created[0];
    }

    /**
     * Get the pricelist of a currency without creating anything.
     *
     * @param string $code Currency code
     * @return int 0 if there is none yet
     * @throws CurrencyException
     */
    public function find(string $code): int
    {
        return $this->search(sprintf(self::NAME, $code), $this->resolveCurrency->execute($code));
    }

    /**
     * Look for a pricelist of the connector.
     *
     * @param string $name
     * @param int $currencyId
     * @return int 0 if there is none
     */
    private function search(string $name, int $currencyId): int
    {
        $ids = $this->odoo->call('product.pricelist', 'search', [
            'domain' => [['name', '=', $name], ['currency_id', '=', $currencyId]],
            'limit' => 1,
        ]);

        return (int)($ids[0] ?? 0);
    }
}
