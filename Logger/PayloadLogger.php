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

namespace MageTips\Odoo\Logger;

use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Records what was sent to Odoo and what came back, when "Debug logging" is switched on.
 *
 * Personal data is masked. Request headers, and so the API key, are never passed in.
 *
 * @since 1.0.0
 */
class PayloadLogger
{
    /** Longest error message copied from Odoo. */
    private const MAX_MESSAGE = 500;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Logger\PayloadMasker */
    private $masker;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Config $config
     * @param PayloadMasker $masker
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        PayloadMasker $masker,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->masker = $masker;
        $this->logger = $logger;
    }

    /**
     * Record one call.
     *
     * @param string $model
     * @param string $method
     * @param array $payload
     * @param int $status HTTP status, 0 if there was no answer
     * @param string $body Raw response body, or the connection error if there was no answer
     * @param float $seconds Time the call took
     * @return void
     */
    public function record(
        string $model,
        string $method,
        array $payload,
        int $status,
        string $body,
        float $seconds
    ): void {
        if (!$this->config->isDebugEnabled()) {
            return;
        }
        $this->logger->debug($model . '.' . $method, [
            'status' => $status,
            'ms' => (int)round($seconds * 1000),
            'request' => $this->masker->mask($model, $payload),
            'response' => $this->response($model, $status, $body),
        ]);
    }

    /**
     * Make the response safe to log.
     *
     * @param string $model
     * @param int $status
     * @param string $body
     * @return mixed
     */
    private function response(string $model, int $status, string $body): mixed
    {
        if ($status === 0) {
            return $this->withoutEmails($body);
        }
        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return sprintf('not JSON, %d bytes', strlen($body));
        }
        // For errors only Odoo's message is useful; its traceback and context can hold anything.
        if ($status >= 400) {
            return $this->withoutEmails((string)($data['message'] ?? ''));
        }
        return $this->masker->mask($model, $data);
    }

    /**
     * Shorten a message and hide email addresses in it.
     *
     * @param string $text
     * @return string
     */
    private function withoutEmails(string $text): string
    {
        return mb_substr((string)preg_replace('/[^\s\'"<>()]+@[^\s\'"<>()]+/', '***', $text), 0, self::MAX_MESSAGE);
    }
}
