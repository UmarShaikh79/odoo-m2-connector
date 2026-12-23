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

namespace MageTips\Odoo\Service\Message;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\Renderer\Placeholder;

/**
 * Keeps messages translatable after they are saved.
 *
 * Consumers and cron do not know which language the reader uses, so the English text and its values are
 * stored, and translated when somebody looks at them.
 *
 * @since 1.0.0
 */
class MessageFormatter
{
    /** Longest value kept for one placeholder, so the stored text stays readable. */
    private const MAX_VALUE = 500;

    /** @var \Magento\Framework\Phrase\Renderer\Placeholder */
    private $placeholder;

    /**
     * @param Placeholder $placeholder Fills in the values without translating, for the log file
     */
    public function __construct(Placeholder $placeholder)
    {
        $this->placeholder = $placeholder;
    }

    /**
     * Turn a phrase or exception into the stored form.
     *
     * @param Phrase|\Throwable $message
     * @return string
     */
    public function encode(Phrase|\Throwable $message): string
    {
        return (string)json_encode($this->toArray($message), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Translate a stored message into the current language. Other text is returned unchanged.
     *
     * @param string|null $stored
     * @return string
     */
    public function render(?string $stored): string
    {
        $data = json_decode((string)$stored, true);
        if (!isset($data['text'])) {
            return (string)$stored;
        }

        return $this->translate($data);
    }

    /**
     * The message in English, so that the log file reads the same whatever language is active.
     *
     * @param Phrase|\Throwable $message
     * @return string
     */
    public function english(Phrase|\Throwable $message): string
    {
        return $this->fill($this->toArray($message));
    }

    /**
     * Split a message into its text and values.
     *
     * @param Phrase|\Throwable $message
     * @return array{text:string, args:array}
     */
    private function toArray(Phrase|\Throwable $message): array
    {
        $phrase = $this->toPhrase($message);
        $args = [];
        foreach (array_values($phrase->getArguments()) as $arg) {
            $args[] = $this->toValue($arg);
        }

        return ['text' => $phrase->getText(), 'args' => $args];
    }

    /**
     * Get the untranslated phrase of a message.
     *
     * @param Phrase|\Throwable $message
     * @return Phrase
     */
    private function toPhrase(Phrase|\Throwable $message): Phrase
    {
        if ($message instanceof Phrase) {
            return $message;
        }

        if ($message instanceof LocalizedException) {
            $phrase = new Phrase($message->getRawMessage(), $message->getParameters());

            return $phrase;
        }

        $phrase = new Phrase('%1', [$message->getMessage()]);

        return $phrase;
    }

    /**
     * Turn one placeholder value into its stored form.
     *
     * @param mixed $arg
     * @return array|string
     */
    private function toValue(mixed $arg): array|string
    {
        if ($arg instanceof Phrase) {
            return $this->toArray($arg);
        }

        if ($arg instanceof \Throwable) {
            return $this->toArray($arg);
        }

        return mb_substr((string)$arg, 0, self::MAX_VALUE);
    }

    /**
     * Translate the text and any nested messages.
     *
     * @param array $data
     * @return string
     */
    private function translate(array $data): string
    {
        $args = [];
        foreach ($data['args'] ?? [] as $arg) {
            $args[] = is_array($arg) ? $this->translate($arg) : $arg;
        }
        $phrase = new Phrase($data['text'], $args);

        return (string)$phrase;
    }

    /**
     * Put the values into the text without translating.
     *
     * @param array $data
     * @return string
     */
    private function fill(array $data): string
    {
        $args = [];
        foreach ($data['args'] as $arg) {
            $args[] = is_array($arg) ? $this->fill($arg) : $arg;
        }
        return $this->placeholder->render([$data['text']], $args);
    }
}
