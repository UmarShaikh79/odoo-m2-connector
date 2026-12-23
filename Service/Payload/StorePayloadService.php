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

namespace MageTips\Odoo\Service\Payload;

use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Api\Data\PayloadLogInterfaceFactory;
use MageTips\Odoo\Api\PayloadLogRepositoryInterface;
use MageTips\Odoo\Logger\PayloadMasker;
use MageTips\Odoo\System\Config;
use Psr\Log\LoggerInterface;

/**
 * Keeps a masked copy of a payload for the admin.
 *
 * @since 1.0.0
 */
class StorePayloadService
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Logger\PayloadMasker */
    private $masker;

    /** @var \MageTips\Odoo\Api\Data\PayloadLogInterfaceFactory */
    private $factory;

    /** @var \MageTips\Odoo\Api\PayloadLogRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Config $config
     * @param PayloadMasker $masker
     * @param PayloadLogInterfaceFactory $factory
     * @param PayloadLogRepositoryInterface $repository
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        PayloadMasker $masker,
        PayloadLogInterfaceFactory $factory,
        PayloadLogRepositoryInterface $repository,
        Json $json,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->masker = $masker;
        $this->factory = $factory;
        $this->repository = $repository;
        $this->json = $json;
        $this->logger = $logger;
    }

    /**
     * Store one payload. A problem here must never stop an export or import.
     *
     * @param string $direction export|import
     * @param string $entityType order|cancel|stock|shipment
     * @param string $reference Order number, SKU or delivery number
     * @param string $model Odoo model the payload belongs to
     * @param array $payload
     * @return void
     */
    public function execute(
        string $direction,
        string $entityType,
        string $reference,
        string $model,
        array $payload
    ): void {
        if (!$this->config->isPayloadStorageEnabled()) {
            return;
        }

        try {
            $record = $this->factory->create();
            $record->setDirection($direction);
            $record->setEntityType($entityType);
            $record->setReference($reference);
            $record->setPayload($this->json->serialize($this->masker->mask($model, $payload)));
            $this->repository->save($record);
        } catch (\Throwable $e) {
            $this->logger->warning('payload not stored: ' . $e->getMessage(), ['reference' => $reference]);
        }
    }
}
