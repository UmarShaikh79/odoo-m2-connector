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

use MageTips\Odoo\Api\PayloadLogRepositoryInterface;
use MageTips\Odoo\System\Config;

/**
 * Deletes stored payloads that are older than the configured number of days.
 *
 * @since 1.0.0
 */
class CleanupPayloadService
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Api\PayloadLogRepositoryInterface */
    private $repository;

    /**
     * @param Config $config
     * @param PayloadLogRepositoryInterface $repository
     */
    public function __construct(
        Config $config,
        PayloadLogRepositoryInterface $repository
    ) {
        $this->config = $config;
        $this->repository = $repository;
    }

    /**
     * Delete the old payloads.
     *
     * @return int Deleted rows
     */
    public function execute(): int
    {
        return $this->repository->deleteOlderThan($this->config->getPayloadRetentionDays());
    }
}
