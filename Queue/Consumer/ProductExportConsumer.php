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
use MageTips\Odoo\Service\Export\Product\ProcessProductExportService;
use MageTips\Odoo\Validator\ProductMessageValidator;
use Psr\Log\LoggerInterface;

/**
 * Consumes product export messages.
 *
 * @since 1.0.0
 */
class ProductExportConsumer
{
    /** @var Json */
    private $json;

    /** @var ProductMessageValidator */
    private $validator;

    /** @var ProcessProductExportService */
    private $processProductExport;

    /** @var LoggerInterface */
    private $logger;

    /**
     * @param Json $json
     * @param ProductMessageValidator $validator
     * @param ProcessProductExportService $processProductExport
     * @param LoggerInterface $logger
     */
    public function __construct(
        Json $json,
        ProductMessageValidator $validator,
        ProcessProductExportService $processProductExport,
        LoggerInterface $logger
    ) {
        $this->json = $json;
        $this->validator = $validator;
        $this->processProductExport = $processProductExport;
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
            $this->logger->error('invalid product message: ' . $e->getLogMessage());
            return;
        }

        $this->processProductExport->execute((int)$data['product_id']);
    }
}
