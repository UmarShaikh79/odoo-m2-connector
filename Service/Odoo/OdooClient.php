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

use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Odoo\Transport\Json2Transport;
use MageTips\Odoo\Service\Odoo\Transport\JsonRpcTransport;
use MageTips\Odoo\System\Config;

/**
 * Client for Odoo. It picks the API that the configured Odoo version offers.
 *
 * @since 1.0.0
 */
class OdooClient
{
    /** The first version with the JSON-2 API. */
    private const FIRST_JSON2_VERSION = 19;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Odoo\Transport\Json2Transport */
    private $json2;

    /** @var \MageTips\Odoo\Service\Odoo\Transport\JsonRpcTransport */
    private $jsonRpc;

    /**
     * @param Config $config
     * @param Json2Transport $json2
     * @param JsonRpcTransport $jsonRpc
     */
    public function __construct(
        Config $config,
        Json2Transport $json2,
        JsonRpcTransport $jsonRpc
    ) {
        $this->config = $config;
        $this->json2 = $json2;
        $this->jsonRpc = $jsonRpc;
    }

    /**
     * Call a method on an Odoo model.
     *
     * @param string $model
     * @param string $method
     * @param array $payload
     * @return mixed
     * @throws TransientException Network problem, timeout, login problem or server error
     * @throws PermanentException Odoo rejects the request
     */
    public function call(string $model, string $method, array $payload): mixed
    {
        if ($this->config->getOdooVersion() < self::FIRST_JSON2_VERSION) {
            return $this->jsonRpc->send($model, $method, $payload);
        }

        return $this->json2->send($model, $method, $payload);
    }
}
