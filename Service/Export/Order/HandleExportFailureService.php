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

namespace MageTips\Odoo\Service\Export\Order;

use Magento\Framework\Phrase;
use MageTips\Odoo\Service\Export\History\AddOrderNoteService;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Export\Queue\OrderQueueService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use Psr\Log\LoggerInterface;

/**
 * Decides whether a failed order is tried again or parked for a person.
 *
 * @since 1.0.0
 */
class HandleExportFailureService
{
    /** @var \MageTips\Odoo\Service\Export\Queue\OrderQueueService */
    private $queue;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \MageTips\Odoo\Service\Export\History\AddOrderNoteService */
    private $addNote;

    /**
     * @param OrderQueueService $queue
     * @param LoggerInterface $logger
     * @param MessageFormatter $formatter
     * @param AddOrderNoteService $addNote
     */
    public function __construct(
        OrderQueueService $queue,
        LoggerInterface $logger,
        MessageFormatter $formatter,
        AddOrderNoteService $addNote
    ) {
        $this->queue = $queue;
        $this->logger = $logger;
        $this->formatter = $formatter;
        $this->addNote = $addNote;
    }

    /**
     * Schedule the next attempt, or give up after the last one.
     *
     * @param int $orderId
     * @param int $attempts
     * @param int[] $delays
     * @param TransientException $error
     * @param Phrase $gaveUp Translatable text with %1 for the error
     * @return void
     */
    public function retry(int $orderId, int $attempts, array $delays, TransientException $error, Phrase $gaveUp): void
    {
        if ($attempts > count($delays)) {
            $reason = new Phrase($gaveUp->getText(), [$error]);
            $this->park($orderId, $attempts, $reason);
            return;
        }

        $this->logger->warning(
            'Temporary error, will retry: ' . $this->formatter->english($error),
            ['order_id' => $orderId, 'attempt' => $attempts]
        );
        $this->queue->markRetry($orderId, $attempts, $this->formatter->encode($error), $delays[$attempts - 1]);
    }

    /**
     * Park the order for a person and write the reason to the Odoo log.
     *
     * @param int $orderId
     * @param int $attempts
     * @param Phrase|\Throwable $reason
     * @return void
     */
    public function park(int $orderId, int $attempts, Phrase|\Throwable $reason): void
    {
        $this->logger->error(
            'Order marked dead: ' . $this->formatter->english($reason),
            ['order_id' => $orderId, 'attempt' => $attempts]
        );
        $this->queue->markDead($orderId, $attempts, $this->formatter->encode($reason));
        $text = $reason instanceof \Throwable ? $reason->getMessage() : (string)$reason;
        $this->addNote->execute($orderId, __('Odoo export failed: %1', $text));
    }
}
