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
use MageTips\Odoo\Service\Export\Order\ProcessOrderExportService;
use MageTips\Odoo\Validator\OrderMessageValidator;
use Psr\Log\LoggerInterface;

/**
 * Consumes the order export queue.
 *
 * @since 1.0.0
 */
class OrderExportConsumer
{
    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Validator\OrderMessageValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Export\Order\ProcessOrderExportService */
    private $processOrderExport;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Json $json
     * @param OrderMessageValidator $validator
     * @param ProcessOrderExportService $processOrderExport
     * @param LoggerInterface $logger
     */
    public function __construct(
        Json $json,
        OrderMessageValidator $validator,
        ProcessOrderExportService $processOrderExport,
        LoggerInterface $logger
    ) {
        $this->json = $json;
        $this->validator = $validator;
        $this->processOrderExport = $processOrderExport;
        $this->logger = $logger;
    }

    /**
     * Handle one queue message. A broken message is logged and dropped.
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
            $this->logger->error('invalid order message: ' . $e->getLogMessage());
            return;
        }

        $this->processOrderExport->execute((int)$data['order_id']);
    }
}
