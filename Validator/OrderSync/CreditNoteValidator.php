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
use MageTips\Odoo\Service\Export\Order\ExportOrderService;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;

/**
 * A credit note posted in Odoo.
 *
 * @since 1.0.0
 */
class CreditNoteValidator implements SituationValidatorInterface
{
    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decision;

    /**
     * @param \MageTips\Odoo\Mapper\OrderSync\DecisionMapper $decision
     */
    public function __construct(
        DecisionMapper $decision
    ) {
        $this->decision = $decision;
    }

    /**
     * @inheritdoc
     */
    public function validate(OrderInterface $order, OdooOrderSnapshot $snapshot): Decision
    {
        $refunded = (float)$order->getTotalRefunded();
        if ($refunded >= (float)$snapshot->getCreditTotal() - ExportOrderService::TOTAL_TOLERANCE) {
            return $this->decision->ignore(__('Already refunded in Magento'));
        }

        if (!$order->canCreditmemo()) {
            return $this->decision->hold(__('Magento does not allow a credit memo on this order'));
        }

        return $this->decision->apply(__('An offline credit memo could be created'));
    }
}
