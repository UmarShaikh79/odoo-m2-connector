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

namespace MageTips\Odoo\Data\Import;

use Magento\Framework\Api\AbstractSimpleObject;

/**
 * What one poll of Odoo did.
 *
 * @since 1.0.0
 */
class PollResult extends AbstractSimpleObject
{
    private const PUBLISHED = 'published';
    private const UNCHANGED = 'unchanged';

    /**
     * Get the number of changes queued.
     *
     * @return int|null
     */
    public function getPublished(): ?int
    {
        return $this->_get(self::PUBLISHED);
    }

    /**
     * Set the number of changes queued.
     *
     * @param int|null $published
     * @return void
     */
    public function setPublished(?int $published): void
    {
        $this->setData(self::PUBLISHED, $published);
    }

    /**
     * Get the number of changes skipped.
     *
     * @return int|null
     */
    public function getUnchanged(): ?int
    {
        return $this->_get(self::UNCHANGED);
    }

    /**
     * Set the number of changes skipped.
     *
     * @param int|null $unchanged
     * @return void
     */
    public function setUnchanged(?int $unchanged): void
    {
        $this->setData(self::UNCHANGED, $unchanged);
    }
}
