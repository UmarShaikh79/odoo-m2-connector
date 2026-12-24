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

use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Data\Odoo\Response;
use MageTips\Odoo\Exception\OdooUnavailableException;
use MageTips\Odoo\Logger\PayloadLogger;

/**
 * Posts one JSON request to Odoo. Used by both transports.
 *
 * @since 1.0.0
 */
class SendRequestService
{
    /** @var \Magento\Framework\HTTP\Client\CurlFactory */
    private $curlFactory;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Logger\PayloadLogger */
    private $debugLog;

    /**
     * @param CurlFactory $curlFactory
     * @param Json $json
     * @param PayloadLogger $debugLog
     */
    public function __construct(
        CurlFactory $curlFactory,
        Json $json,
        PayloadLogger $debugLog
    ) {
        $this->curlFactory = $curlFactory;
        $this->json = $json;
        $this->debugLog = $debugLog;
    }

    /**
     * Send the request.
     *
     * @param string $url
     * @param array $headers
     * @param array $body
     * @param string $model Only for the debug log
     * @param string $method Only for the debug log
     * @param array $logPayload What the debug log shows as the request. Never put a key in it.
     * @return Response
     * @throws OdooUnavailableException If there is no answer, or one that says to try again later
     */
    public function execute(
        string $url,
        array $headers,
        array $body,
        string $model,
        string $method,
        array $logPayload
    ): Response {
        $curl = $this->curlFactory->create();
        $curl->setTimeout(15);
        $curl->setOption(CURLOPT_CONNECTTIMEOUT, 5);
        $curl->setHeaders($headers + ['Content-Type' => 'application/json']);

        $start = microtime(true);
        try {
            $curl->post($url, $this->json->serialize($body));
        } catch (\Throwable $e) {
            $this->debugLog->record($model, $method, $logPayload, 0, $e->getMessage(), microtime(true) - $start);
            $previous = $e instanceof \Exception ? $e : null;

            throw new OdooUnavailableException(__('Odoo unreachable: %1', $e->getMessage()), $previous);
        }

        $status = (int)$curl->getStatus();
        $answer = (string)$curl->getBody();
        $this->debugLog->record($model, $method, $logPayload, $status, $answer, microtime(true) - $start);
        if ($this->isTemporary($status)) {
            throw $this->createUnavailableException($status, $answer);
        }

        $response = new Response();
        $response->setStatus($status);
        $response->setBody($answer);

        return $response;
    }

    /**
     * Build the error of a failed request, with what Odoo said when the key was refused.
     *
     * @param int $status
     * @param string $answer
     * @return OdooUnavailableException
     */
    private function createUnavailableException(int $status, string $answer): OdooUnavailableException
    {
        $message = __('Odoo HTTP %1', $status);
        $reason = $this->readMessage($answer);
        // For example "You are not allowed to access 'Payments' records": the Odoo user is missing a right.
        if ($this->isMissingRight($status, $reason)) {
            $message = __('Odoo HTTP %1: %2', $status, $this->getErrorMessage($answer));
        }

        $exception = new OdooUnavailableException($message);

        return $exception;
    }

    /**
     * Decode the body of a successful answer.
     *
     * @param Response $response
     * @return mixed
     * @throws OdooUnavailableException
     */
    public function decode(Response $response): mixed
    {
        try {
            return $this->json->unserialize((string)$response->getBody());
        } catch (\InvalidArgumentException $e) {
            // For example a maintenance page from a proxy, sent with HTTP 200.
            throw new OdooUnavailableException(__('Odoo HTTP %1 returned invalid JSON', $response->getStatus()), $e);
        }
    }

    /**
     * Get the first line of the "message" of an error answer, or of the whole answer.
     *
     * @param string $body
     * @return string
     */
    public function getErrorMessage(string $body): string
    {
        $firstLine = strtok($this->readMessage($body), "\n");
        if ($firstLine === false) {
            $firstLine = $body;
        }

        return mb_substr(trim($firstLine), 0, 300);
    }

    /**
     * Read the "message" field of an error answer.
     *
     * @param string $body
     * @return string Empty if there is none
     */
    private function readMessage(string $body): string
    {
        try {
            $decoded = $this->json->unserialize($body);
        } catch (\InvalidArgumentException) {
            return '';
        }

        if (!is_array($decoded)) {
            return '';
        }

        return (string)($decoded['message'] ?? '');
    }

    /**
     * Can the same request work later?
     *
     * @param int $status HTTP status, 0 if there was no answer
     * @return bool
     */
    private function isTemporary(int $status): bool
    {
        if ($status === 0) {
            return true;
        }

        if ($status >= 500) {
            return true;
        }

        // 401 and 403 usually mean a wrong or expired key: retrying lets the orders recover once it is fixed.
        return in_array($status, [401, 403, 408, 429], true);
    }

    /**
     * Did Odoo refuse the request and say why?
     *
     * @param int $status
     * @param string $reason
     * @return bool
     */
    private function isMissingRight(int $status, string $reason): bool
    {
        if ($status !== 403) {
            return false;
        }

        return $reason !== '';
    }
}
