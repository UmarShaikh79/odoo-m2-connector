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

namespace MageTips\Odoo\Mapper\OrderSync;

use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\System\Config\Source\SyncResult;
use Magento\Framework\Phrase;

/**
 * Builds decisions.
 *
 * @since 1.0.0
 */
class DecisionMapper
{
    /**
     * The change could be applied.
     *
     * @param Phrase $reason
     * @return Decision
     */
    public function apply(Phrase $reason): Decision
    {
        return $this->map(SyncResult::APPLY, $reason);
    }

    /**
     * Magento needs nothing.
     *
     * @param Phrase $reason
     * @return Decision
     */
    public function ignore(Phrase $reason): Decision
    {
        return $this->map(SyncResult::IGNORE, $reason);
    }

    /**
     * The change could be applied despite a small difference.
     *
     * @param Phrase $reason
     * @return Decision
     */
    public function tolerate(Phrase $reason): Decision
    {
        return $this->map(SyncResult::TOLERATE, $reason);
    }

    /**
     * A person has to look.
     *
     * @param Phrase $reason
     * @return Decision
     */
    public function hold(Phrase $reason): Decision
    {
        return $this->map(SyncResult::HOLD, $reason);
    }

    /**
     * Map the values.
     *
     * @param string $result
     * @param Phrase $reason
     * @return Decision
     */
    private function map(string $result, Phrase $reason): Decision
    {
        $decision = new Decision();
        $decision->setResult($result);
        $decision->setReason($reason);

        return $decision;
    }
}
