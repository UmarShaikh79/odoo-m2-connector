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

namespace MageTips\Odoo\Data\OrderSync;

use Magento\Framework\Api\AbstractSimpleObject;
use Magento\Framework\Phrase;

/**
 * What would happen to one change, and why.
 *
 * @since 1.0.0
 */
class Decision extends AbstractSimpleObject
{
    private const RESULT = 'result';
    private const REASON = 'reason';

    /**
     * Get the result.
     *
     * @return string|null
     */
    public function getResult(): ?string
    {
        return $this->_get(self::RESULT);
    }

    /**
     * Set the result.
     *
     * @param string|null $result
     * @return void
     */
    public function setResult(?string $result): void
    {
        $this->setData(self::RESULT, $result);
    }

    /**
     * Get the reason.
     *
     * @return \Magento\Framework\Phrase|null
     */
    public function getReason(): ?Phrase
    {
        return $this->_get(self::REASON);
    }

    /**
     * Set the reason.
     *
     * @param \Magento\Framework\Phrase|null $reason
     * @return void
     */
    public function setReason(?Phrase $reason): void
    {
        $this->setData(self::REASON, $reason);
    }
}
