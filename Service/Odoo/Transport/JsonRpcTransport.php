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
use MageTips\Odoo\Exception\OdooUnavailableException;
use MageTips\Odoo\System\Config;

/**
 * The JSON-RPC API of Odoo 17 and 18, which have no JSON-2 API.
 *
 * POST {url}/jsonrpc. The API key replaces the password; a user ID is needed for every call.
 *
 * @since 1.0.0
 */
class JsonRpcTransport implements TransportInterface
{
    /** Arguments that execute_kw expects by position, in this order. */
    private const POSITIONAL = ['ids', 'vals_list', 'vals'];

    /** Odoo errors that can pass on their own or after the settings are fixed. */
    private const TEMPORARY_ERRORS = [
        'odoo.exceptions.AccessDenied',
        'odoo.exceptions.AccessError',
        'psycopg2.OperationalError',
        'psycopg2.errors.LockNotAvailable',
        'psycopg2.errors.SerializationFailure',
    ];

    /** @var array<string, int> */
    private array $userIds = [];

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
        $positional = [];
        foreach (self::POSITIONAL as $name) {
            if (!array_key_exists($name, $payload)) {
                continue;
            }

            $positional[] = $payload[$name];
            unset($payload[$name]);
        }

        $args = [
            $this->config->getDatabase(),
            $this->getUserId(),
            $this->config->getApiKey(),
            $model,
            $method,
            $positional,
            // An empty list would arrive as a list, but Odoo expects a dictionary.
            (object)$payload,
        ];

        return $this->request('object', 'execute_kw', $args, $model, $method, $payload);
    }

    /**
     * Log in once per account.
     *
     * @return int
     * @throws OdooUnavailableException If the login or the key is wrong
     */
    private function getUserId(): int
    {
        $database = $this->config->getDatabase();
        $login = $this->config->getLogin();
        $apiKey = $this->config->getApiKey();
        $account = hash('sha256', implode('|', [$this->config->getBaseUri(), $database, $login, $apiKey]));
        if (isset($this->userIds[$account])) {
            return $this->userIds[$account];
        }

        $args = [$database, $login, $apiKey, (object)[]];
        $userId = (int)$this->request('common', 'authenticate', $args, 'res.users', 'authenticate', []);
        if (!$userId) {
            throw new OdooUnavailableException(__('Odoo login failed. Check the login and the API key.'));
        }

        $this->userIds[$account] = $userId;

        return $userId;
    }

    /**
     * Call one service method.
     *
     * @param string $service
     * @param string $serviceMethod
     * @param array $args
     * @param string $model
     * @param string $method
     * @param array $logPayload
     * @return mixed
     */
    private function request(
        string $service,
        string $serviceMethod,
        array $args,
        string $model,
        string $method,
        array $logPayload
    ): mixed {
        $url = $this->config->getBaseUri() . '/jsonrpc';
        $body = [
            'jsonrpc' => '2.0',
            'method' => 'call',
            'id' => 1,
            'params' => ['service' => $service, 'method' => $serviceMethod, 'args' => $args],
        ];
        $response = $this->sendRequest->execute($url, [], $body, $model, $method, $logPayload);
        if ($response->getStatus() >= 400) {
            $message = $this->sendRequest->getErrorMessage((string)$response->getBody());

            throw new OdooRequestException(__('Odoo HTTP %1: %2', $response->getStatus(), $message));
        }

        $answer = (array)$this->sendRequest->decode($response);
        if (isset($answer['error'])) {
            $this->fail((array)$answer['error']);
        }

        return $answer['result'] ?? null;
    }

    /**
     * Turn an error answer into an exception. JSON-RPC sends errors with HTTP 200.
     *
     * @param array $error
     * @return never
     * @throws OdooUnavailableException
     * @throws OdooRequestException
     */
    private function fail(array $error): never
    {
        $name = (string)($error['data']['name'] ?? '');
        $text = (string)($error['data']['message'] ?? $error['message'] ?? '');
        $message = mb_substr(trim((string)strtok($text, "\n")), 0, 300);
        if (in_array($name, self::TEMPORARY_ERRORS, true)) {
            throw new OdooUnavailableException(__('Odoo error: %1', $message));
        }

        throw new OdooRequestException(__('Odoo error: %1', $message));
    }
}
