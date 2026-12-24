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

namespace MageTips\Odoo\Service\Import;

use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\InboundLogInterface;
use MageTips\Odoo\Api\Data\InboundLogInterfaceFactory;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;

/**
 * Remembers which Odoo changes were handled, and how.
 *
 * @since 1.0.0
 */
class InboundResultService
{
    /** @var \MageTips\Odoo\Api\InboundLogRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Api\Data\InboundLogInterfaceFactory */
    private $factory;

    /**
     * @param InboundLogRepositoryInterface $repository
     * @param InboundLogInterfaceFactory $factory
     */
    public function __construct(
        InboundLogRepositoryInterface $repository,
        InboundLogInterfaceFactory $factory
    ) {
        $this->repository = $repository;
        $this->factory = $factory;
    }

    /**
     * Was this change, or a newer one, already handled?
     *
     * @param string $kind
     * @param string $ref
     * @param string $writeDate
     * @return bool
     */
    public function isHandled(string $kind, string $ref, string $writeDate): bool
    {
        try {
            $record = $this->repository->getByReference($kind, $ref);
        } catch (NoSuchEntityException) {
            return false;
        }

        // An older change must never overwrite a newer one, even if the newer one failed.
        $stored = (string)$record->getOdooWriteDate();
        if ($stored > $writeDate) {
            return true;
        }

        if ($stored < $writeDate) {
            return false;
        }

        // The same change again: handle it once more only if it failed.
        return $record->getStatus() !== InboundLogInterface::FAILED;
    }

    /**
     * Get what was recorded for a change before.
     *
     * @param string $kind
     * @param string $ref
     * @return InboundLogInterface|null
     */
    public function find(string $kind, string $ref): ?InboundLogInterface
    {
        try {
            return $this->repository->getByReference($kind, $ref);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * Save the result of one change.
     *
     * @param string $kind
     * @param string $ref
     * @param string $status
     * @param string|null $writeDate
     * @param string $message
     * @param string|null $payload
     * @param int|null $shipmentId Shipment made from the change; an earlier one is kept when empty
     * @return void
     */
    public function record(
        string $kind,
        string $ref,
        string $status,
        ?string $writeDate,
        string $message,
        ?string $payload = null,
        ?int $shipmentId = null
    ): void {
        try {
            $record = $this->repository->getByReference($kind, $ref);
        } catch (NoSuchEntityException) {
            $record = $this->factory->create();
            $record->setKind($kind);
            $record->setRef($ref);
        }

        if ($shipmentId) {
            $record->setShipmentId($shipmentId);
        }

        $record->setStatus($status);
        $record->setOdooWriteDate($writeDate);
        $record->setMessage(mb_substr($message, 0, 2000));
        // Only a failed message is needed again, to requeue it.
        $record->setPayload($status === InboundLogInterface::FAILED ? $payload : null);
        $record->setAttempts((int)$record->getAttempts() + 1);
        // A loaded record carries its old date, which would be written back as it is.
        $record->setUpdatedAt(gmdate('Y-m-d H:i:s'));
        $this->repository->save($record);
    }
}
