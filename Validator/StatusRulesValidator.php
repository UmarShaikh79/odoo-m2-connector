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

use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Phrase;
use Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory;
use MageTips\Odoo\System\Config\Source\SyncAction;

/**
 * Checks the rows of the order change rules before they are saved.
 *
 * @since 1.0.0
 */
class StatusRulesValidator
{
    /** @var \Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory */
    private $statusCollectionFactory;

    /**
     * @param CollectionFactory $statusCollectionFactory
     */
    public function __construct(CollectionFactory $statusCollectionFactory)
    {
        $this->statusCollectionFactory = $statusCollectionFactory;
    }

    /**
     * Refuse two rules for one situation, and statuses no order can have.
     *
     * @param array $rows
     * @return void
     * @throws ValidatorException
     */
    public function validate(array $rows): void
    {
        $situations = array_column($rows, 'situation');
        if (count($situations) !== count(array_unique($situations))) {
            throw new ValidatorException(new Phrase('Add only one rule for each Odoo situation.'));
        }

        foreach ($rows as $row) {
            $this->validateRow((array)$row);
        }

        $statuses = array_filter(array_column($rows, 'status'), 'strlen');
        $unknown = array_diff($statuses, $this->getAssignedStatuses());
        if ($unknown) {
            throw new ValidatorException(
                new Phrase('Assign the status "%1" to an order state first.', [reset($unknown)])
            );
        }
    }

    /**
     * Refuse a rule that could not do what it says.
     *
     * @param array $row
     * @return void
     * @throws ValidatorException
     */
    private function validateRow(array $row): void
    {
        $comment = (bool)($row['comment'] ?? true);
        if ((bool)($row['notify'] ?? false) && !$comment) {
            throw new ValidatorException(new Phrase('A customer email needs a comment.'));
        }

        if (($row['action'] ?? '') !== SyncAction::UPDATE) {
            return;
        }

        if (!$comment && ($row['status'] ?? '') === '') {
            throw new ValidatorException(new Phrase('"Update order" needs a status or a comment.'));
        }
    }

    /**
     * Get the statuses that belong to an order state.
     *
     * @return string[]
     */
    private function getAssignedStatuses(): array
    {
        $assigned = [];
        foreach ($this->statusCollectionFactory->create()->joinStates() as $status) {
            if ($status->getState()) {
                $assigned[] = (string)$status->getStatus();
            }
        }

        return $assigned;
    }
}
