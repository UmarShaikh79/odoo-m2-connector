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

namespace MageTips\Odoo\Service\Odoo\Transport;

use MageTips\Odoo\Exception\OdooRequestException;
use MageTips\Odoo\System\Config;

/**
 * The JSON-2 API of Odoo 19 and newer.
 *
 * POST {url}/json/2/{model}/{method} with a bearer API key and the database header.
 *
 * @since 1.0.0
 */
class Json2Transport implements TransportInterface
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Odoo\Transport\SendRequestService */
    private $sendRequest;

    /**
     * @param Config $config
     * @param SendRequestService $sendRequest
     */
    public function __construct(
        Config $config,
        SendRequestService $sendRequest
    ) {
        $this->config = $config;
        $this->sendRequest = $sendRequest;
    }

    /**
     * @inheritdoc
     */
    public function send(string $model, string $method, array $payload): mixed
    {
        $url = sprintf('%s/json/2/%s/%s', $this->config->getBaseUri(), $model, $method);
        $headers = [
            'Authorization' => 'bearer ' . $this->config->getApiKey(),
            'X-Odoo-Database' => $this->config->getDatabase(),
        ];
        $response = $this->sendRequest->execute($url, $headers, $payload, $model, $method, $payload);
        if ($response->getStatus() >= 400) {
            $message = $this->sendRequest->getErrorMessage((string)$response->getBody());

            throw new OdooRequestException(__('Odoo HTTP %1: %2', $response->getStatus(), $message));
        }

        return $this->sendRequest->decode($response);
    }
}
