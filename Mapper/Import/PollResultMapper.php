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

namespace MageTips\Odoo\Mapper\Import;

use MageTips\Odoo\Data\Import\PollResult;

/**
 * Builds the result of a poll.
 *
 * @since 1.0.0
 */
class PollResultMapper
{
    /**
     * Map the values.
     *
     * @param int $published
     * @param int $unchanged
     * @return PollResult
     */
    public function map(int $published, int $unchanged): PollResult
    {
        $result = new PollResult();
        $result->setPublished($published);
        $result->setUnchanged($unchanged);

        return $result;
    }
}
