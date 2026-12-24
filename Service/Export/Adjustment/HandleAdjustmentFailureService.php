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

namespace MageTips\Odoo\Service\Export\Adjustment;

use Magento\Framework\Phrase;
use MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface as Queue;
use MageTips\Odoo\Api\Data\AdjustmentInterface;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Export\History\AddOrderNoteService;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Retries or parks a credit memo or partial cancellation that could not be sent.
 *
 * @since 1.0.0
 */
class HandleAdjustmentFailureService
{
    /** @var \MageTips\Odoo\Api\AdjustmentQueueRepositoryInterface */
    private $queue;

    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Service\Export\History\AddOrderNoteService */
    private $addNote;

    /**
     * @param Queue $queue
     * @param Config $config
     * @param MessageFormatter $formatter
     * @param LoggerInterface $logger
     * @param AddOrderNoteService $addNote
     */
    public function __construct(
        Queue $queue,
        Config $config,
        MessageFormatter $formatter,
        LoggerInterface $logger,
        AddOrderNoteService $addNote
    ) {
        $this->queue = $queue;
        $this->config = $config;
        $this->formatter = $formatter;
        $this->logger = $logger;
        $this->addNote = $addNote;
    }

    /**
     * Try again later, or park it when all retries are used.
     *
     * @param AdjustmentInterface $adjustment
     * @param TransientException $error
     * @return void
     */
    public function retry(AdjustmentInterface $adjustment, TransientException $error): void
    {
        $attempts = (int)$adjustment->getAttempts();
        $delays = $this->config->getRetryDelays();
        if ($attempts > count($delays)) {
            $this->park($adjustment, __('Gave up after retries: %1', $error->getMessage()));

            return;
        }

        $this->logger->warning('Temporary error, will retry: ' . $this->formatter->english($error), [
            'reference' => $adjustment->getReference(),
            'attempt' => $attempts,
        ]);
        $message = $this->formatter->encode($error);
        $this->queue->finish((int)$adjustment->getEntityId(), Queue::RETRY, $message, $delays[$attempts - 1]);
    }

    /**
     * Stop retrying. An admin can replay it once the cause is fixed.
     *
     * @param AdjustmentInterface $adjustment
     * @param Phrase|\Throwable $reason
     * @return void
     */
    public function park(AdjustmentInterface $adjustment, Phrase|\Throwable $reason): void
    {
        $this->logger->error('Not sent to Odoo: ' . $this->formatter->english($reason), [
            'reference' => $adjustment->getReference(),
        ]);
        $this->queue->finish((int)$adjustment->getEntityId(), Queue::DEAD, $this->formatter->encode($reason));

        $text = $reason instanceof \Throwable ? $reason->getMessage() : (string)$reason;
        $note = __('Odoo update for %1 failed: %2', $adjustment->getReference(), $text);
        $this->addNote->execute((int)$adjustment->getOrderId(), $note);
    }
}
