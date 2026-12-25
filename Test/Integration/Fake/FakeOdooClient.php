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

namespace MageTips\Odoo\Test\Integration\Fake;

use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Stands in for Odoo: no network, answers per "model.method".
 */
class FakeOdooClient extends OdooClient
{
    /** @var array<string, mixed> */
    private array $answers = [];

    /** @var array[] */
    private array $calls = [];

    public function __construct()
    {
    }

    /**
     * Forget answers and calls of the previous test.
     *
     * @return void
     */
    public function reset(): void
    {
        $this->answers = [];
        $this->calls = [];
    }

    /**
     * Set the answer of one call. A \Throwable is thrown, a \Closure gets the payload and returns the answer.
     *
     * @param string $call "model.method"
     * @param mixed $answer
     * @return void
     */
    public function answer(string $call, mixed $answer): void
    {
        $this->answers[$call] = $answer;
    }

    /**
     * @inheritdoc
     */
    public function call(string $model, string $method, array $payload): mixed
    {
        $this->calls[$model . '.' . $method][] = $payload;
        $answer = $this->answers[$model . '.' . $method] ?? [];
        if ($answer instanceof \Throwable) {
            throw $answer;
        }
        if ($answer instanceof \Closure) {
            return $answer($payload);
        }

        return $answer;
    }

    /**
     * Set all answers of a fixture file in "_files/odoo".
     *
     * @param string $name
     * @return void
     */
    public function answerFrom(string $name): void
    {
        foreach (include __DIR__ . '/../_files/odoo/' . $name . '.php' as $call => $answer) {
            $this->answer($call, $answer);
        }
    }

    /**
     * Get the payloads of one call.
     *
     * @param string $call "model.method"
     * @return array[]
     */
    public function getCalls(string $call): array
    {
        return $this->calls[$call] ?? [];
    }
}
