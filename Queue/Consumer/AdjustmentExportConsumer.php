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

namespace MageTips\Odoo\Queue\Consumer;

use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Exception\PermanentException;
use MageTips\Odoo\Service\Export\Adjustment\ProcessAdjustmentService;
use MageTips\Odoo\Validator\AdjustmentMessageValidator;
use Psr\Log\LoggerInterface;

/**
 * Takes credit memos and partial cancellations from the queue.
 *
 * @since 1.0.0
 */
class AdjustmentExportConsumer
{
    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Validator\AdjustmentMessageValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Export\Adjustment\ProcessAdjustmentService */
    private $processAdjustment;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Json $json
     * @param AdjustmentMessageValidator $validator
     * @param ProcessAdjustmentService $processAdjustment
     * @param LoggerInterface $logger
     */
    public function __construct(
        Json $json,
        AdjustmentMessageValidator $validator,
        ProcessAdjustmentService $processAdjustment,
        LoggerInterface $logger
    ) {
        $this->json = $json;
        $this->validator = $validator;
        $this->processAdjustment = $processAdjustment;
        $this->logger = $logger;
    }

    /**
     * Process one message.
     *
     * @param string $message
     * @return void
     */
    public function process(string $message): void
    {
        $data = (array)$this->json->unserialize($message);
        try {
            $this->validator->validate($data);
        } catch (PermanentException $e) {
            $this->logger->error('invalid adjustment message: ' . $e->getLogMessage());
            return;
        }

        $this->processAdjustment->execute((int)$data['id']);
    }
}
