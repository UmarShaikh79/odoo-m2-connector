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

use MageTips\Odoo\Data\OrderSync\Decision;
use MageTips\Odoo\Data\OrderSync\OdooOrderSnapshot;
use MageTips\Odoo\Data\OrderSync\StatusRule;
use MageTips\Odoo\Mapper\OrderSync\DecisionMapper;
use MageTips\Odoo\Service\Import\OrderSync\DecideChangeService;
use MageTips\Odoo\System\Config\Source\ApplyState;
use MageTips\Odoo\System\Config\Source\OdooSituation;
use MageTips\Odoo\System\Config\Source\SyncAction;
use MageTips\Odoo\System\Config\Source\SyncResult;
use MageTips\Odoo\System\OrderSyncConfig;
use MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Plans what the rules let a change write to the order.
 *
 * @since 1.0.0
 */
class PlanOrderUpdateService
{
    /** @var \MageTips\Odoo\System\OrderSyncConfig */
    private $config;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\DecideChangeService */
    private $decide;

    /** @var \MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator */
    private $applyValidator;

    /** @var \MageTips\Odoo\Mapper\OrderSync\DecisionMapper */
    private $decisionMapper;

    /**
     * @param \MageTips\Odoo\System\OrderSyncConfig $config
     * @param \MageTips\Odoo\Service\Import\OrderSync\DecideChangeService $decide
     * @param \MageTips\Odoo\Validator\OrderSync\ApplyChangeValidator $applyValidator
     * @param \MageTips\Odoo\Mapper\OrderSync\DecisionMapper $decisionMapper
     */
    public function __construct(
        OrderSyncConfig $config,
        DecideChangeService $decide,
        ApplyChangeValidator $applyValidator,
        DecisionMapper $decisionMapper
    ) {
        $this->config = $config;
        $this->decide = $decide;
        $this->applyValidator = $applyValidator;
        $this->decisionMapper = $decisionMapper;
    }

    /**
     * Get the latest stage whose rule sets a status.
     *
     * @param OrderInterface $order
     * @param string[] $situations In the order they usually happen
     * @return string Empty if none sets a status
     */
    public function getStatusLeader(OrderInterface $order, array $situations): string
    {
        $leader = '';
        foreach ($situations as $situation) {
            $rule = $this->config->getRule($situation, (int)$order->getStoreId());
            if ($rule->getAction() !== SyncAction::UPDATE) {
                continue;
            }

            if ((string)$rule->getStatus() === '') {
                continue;
            }

            // A changed total is not a stage, so it never outranks one.
            if ($situation === OdooSituation::LINES_CHANGED && $leader !== '') {
                continue;
            }

            $leader = $situation;
        }

        return $leader;
    }

    /**
     * Is the row already written, being written, given up, or decided by an admin?
     *
     * @param array $existing
     * @return bool
     */
    public function isSettled(array $existing): bool
    {
        $reviewed = [SyncResult::APPROVED, SyncResult::DISMISSED];
        if (in_array($existing['result'] ?? null, $reviewed, true)) {
            return true;
        }

        $settled = [ApplyState::PROCESSING, ApplyState::DONE, ApplyState::FAILED];

        return in_array($existing['apply_state'] ?? null, $settled, true);
    }

    /**
     * Decide the result, including whether the order can be updated if the rule asks for it.
     *
     * @param string $situation
     * @param OrderInterface $order
     * @param OdooOrderSnapshot $snapshot
     * @param StatusRule $rule
     * @param string $status
     * @return Decision
     */
    public function getDecision(
        string $situation,
        OrderInterface $order,
        OdooOrderSnapshot $snapshot,
        StatusRule $rule,
        string $status
    ): Decision {
        $decision = $this->decide->execute($situation, $order, $snapshot);
        if ($rule->getAction() !== SyncAction::UPDATE) {
            return $decision;
        }

        if ($decision->getResult() === SyncResult::HOLD) {
            return $decision;
        }

        $problem = $this->applyValidator->validate($order, $status);

        return $problem ? $this->decisionMapper->hold($problem) : $decision;
    }

    /**
     * Should the change be written to the order?
     *
     * A change recorded before its rule was set to update stays unwritten.
     *
     * @param array $existing
     * @param StatusRule $rule
     * @param Decision $decision
     * @param string $status
     * @return string|null
     */
    public function getApplyState(array $existing, StatusRule $rule, Decision $decision, string $status): ?string
    {
        $current = $existing['apply_state'] ?? null;
        if ($existing && $current === null) {
            return null;
        }

        if ($rule->getAction() !== SyncAction::UPDATE) {
            return null;
        }

        if ($decision->getResult() === SyncResult::HOLD) {
            return ApplyState::WAITING;
        }

        if ($status === '' && !$rule->getComment()) {
            return null;
        }

        return ApplyState::QUEUED;
    }
}
