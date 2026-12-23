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

use MageTips\Odoo\Queue\Publisher\ProductExportPublisher;

/**
 * Remembers what would have been published.
 */
class FakeProductExportPublisher extends ProductExportPublisher
{
    /** @var array */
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
     * @param int $productId
     */
    public function publish(int $productId): void
    {
        $this->published[] = $productId;
    }

    /**
     * Get the published messages.
     *
     * @return array
     */
    public function getPublished(): array
    {
        return $this->published;
    }
}
