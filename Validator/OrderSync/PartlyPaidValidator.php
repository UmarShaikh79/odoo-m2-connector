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

namespace MageTips\Odoo\Validator\OrderSync;

use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Mapper\OrderSync\DecisionMapper;
use MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * An invoice partly paid in Odoo.
 *
 * @since 1.0.0
 */
class PartlyPaidValidator implements SituationValidatorInterface
{
    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decision;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService */
    private $expectedTotal;

    /**
     * @param \MageTips\Odoo\Mapper\OrderSync\DecisionMapper $decision
     * @param \MageTips\Odoo\Service\Import\OrderSync\GetExpectedTotalService $expectedTotal
     */
    public function __construct(
        DecisionMapper $decision,
        GetExpectedTotalService $expectedTotal
    ) {
        $this->decision = $decision;
        $this->expectedTotal = $expectedTotal;
    }

    /**
     * @inheritdoc
     */
    public function validate(OrderInterface $order, OdooOrderSnapshot $snapshot): Decision
    {
        if ((float)$order->getTotalPaid() >= $this->expectedTotal->execute($order)) {
            return $this->decision->ignore(__('Already paid in Magento'));
        }

        return $this->decision->hold(__('Magento cannot record part of a payment'));
    }
}
