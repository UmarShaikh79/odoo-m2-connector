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
use MageTips\Odoo\Mapper\Inventory\StockChangeMapper;
use MageTips\Odoo\Service\Import\Inventory\UpdateStockService;
use MageTips\Odoo\Validator\StockMessageValidator;
use Psr\Log\LoggerInterface;

/**
 * Consumes the stock import queue.
 *
 * @since 1.0.0
 */
class StockImportConsumer
{
    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Validator\StockMessageValidator */
    private $validator;

    /** @var \MageTips\Odoo\Mapper\Inventory\StockChangeMapper */
    private $mapper;

    /** @var \MageTips\Odoo\Service\Import\Inventory\UpdateStockService */
    private $service;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Json $json
     * @param StockMessageValidator $validator
     * @param StockChangeMapper $mapper
     * @param UpdateStockService $service
     * @param LoggerInterface $logger
     */
    public function __construct(
        Json $json,
        StockMessageValidator $validator,
        StockChangeMapper $mapper,
        UpdateStockService $service,
        LoggerInterface $logger
    ) {
        $this->json = $json;
        $this->validator = $validator;
        $this->mapper = $mapper;
        $this->service = $service;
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
            $this->logger->error('invalid stock message: ' . $e->getLogMessage());
            return;
        }

        $this->service->execute($this->mapper->map($data), $message);
    }
}
