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

namespace MageTips\Odoo\Service\Import\OrderSync;

use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Message\MessageFormatter;
use MageTips\Odoo\System\Config\Source\SyncResult;
use Magento\Framework\Phrase;

/**
 * Lists a change that could not be written as held for review.
 *
 * @since 1.0.0
 */
class HoldChangeService
{
    /** @var \MageTips\Odoo\Model\ResourceModel\StatusChangeResource */
    private $resource;

    /** @var \MageTips\Odoo\Service\Message\MessageFormatter */
    private $formatter;

    /**
     * @param \MageTips\Odoo\Model\ResourceModel\StatusChangeResource $resource
     * @param \MageTips\Odoo\Service\Message\MessageFormatter $formatter
     */
    public function __construct(
        StatusChangeResource $resource,
        MessageFormatter $formatter
    ) {
        $this->resource = $resource;
        $this->formatter = $formatter;
    }

    /**
     * Hold the change, taking back an approval it may have had.
     *
     * @param int $id
     * @param string $applyState
     * @param Phrase $reason
     * @return void
     */
    public function execute(int $id, string $applyState, Phrase $reason): void
    {
        $this->resource->updateById($id, [
            'apply_state' => $applyState,
            'result' => SyncResult::HOLD,
            'reason' => $this->formatter->encode($reason),
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }
}
