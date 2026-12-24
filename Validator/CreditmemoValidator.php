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

namespace MageTips\Odoo\Validator;

use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Model\Order\Creditmemo;
use MageTips\Odoo\Mapper\Order\RemovedQuantityMapper;
use MageTips\Odoo\System\Config;

/**
 * Checks a credit memo before it is queued.
 *
 * @since 1.0.0
 */
class CreditmemoValidator
{
    /** @var \MageTips\Odoo\System\Config */
    private $config;

    /** @var \MageTips\Odoo\Mapper\Order\RemovedQuantityMapper */
    private $removedQuantity;

    /**
     * @param Config $config
     * @param RemovedQuantityMapper $removedQuantity
     */
    public function __construct(
        Config $config,
        RemovedQuantityMapper $removedQuantity
    ) {
        $this->config = $config;
        $this->removedQuantity = $removedQuantity;
    }

    /**
     * Should the credit memo go to Odoo?
     *
     * @param CreditmemoInterface|null $creditmemo
     * @return bool
     */
    public function isValid(?CreditmemoInterface $creditmemo): bool
    {
        if (!$creditmemo) {
            return false;
        }

        if (!$creditmemo->getEntityId()) {
            return false;
        }

        if (!$this->config->isEnabled()) {
            return false;
        }

        if ($this->config->isCreditmemoExportEnabled()) {
            return true;
        }

        return $this->hasUnshippedRefund($creditmemo);
    }

    /**
     * Was something refunded that has not been shipped?
     *
     * @param CreditmemoInterface $creditmemo
     * @return bool
     */
    private function hasUnshippedRefund(CreditmemoInterface $creditmemo): bool
    {
        if (!$creditmemo instanceof Creditmemo) {
            return false;
        }

        foreach ($creditmemo->getOrder()->getItems() as $item) {
            if ($item->getParentItemId()) {
                continue;
            }

            if ($this->removedQuantity->getUnshippedRefund($item, 0.0) > 0) {
                return true;
            }
        }

        return false;
    }
}
