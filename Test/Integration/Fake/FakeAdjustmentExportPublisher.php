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

namespace MageTips\Odoo\Test\Integration\Fake;

use MageTips\Odoo\Queue\Publisher\AdjustmentExportPublisher;

/**
 * Remembers what would have been published.
 */
class FakeAdjustmentExportPublisher extends AdjustmentExportPublisher
{
    /** @var int[] */
    private array $published = [];

    public function __construct()
    {
    }

    /**
     * Forget the messages of the previous test.
     *
     * @return void
     */
    public function reset(): void
    {
        $this->published = [];
    }

    /**
     * @inheritdoc
     */
    public function publish(int $id): void
    {
        $this->published[] = $id;
    }

    /**
     * Get the published row IDs.
     *
     * @return int[]
     */
    public function getPublished(): array
    {
        return $this->published;
    }
}
