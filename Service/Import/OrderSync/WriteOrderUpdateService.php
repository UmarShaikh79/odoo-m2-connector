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

use MageTips\Odoo\Data\OrderSync\StatusRule;
use MageTips\Odoo\System\Config\Source\OdooSituation;
use Magento\Framework\App\Area;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\OrderCommentSender;
use Magento\Store\Model\App\Emulation;
use Psr\Log\LoggerInterface;

/**
 * Writes the status and comment of one change to the order.
 *
 * @since 1.0.0
 */
class WriteOrderUpdateService
{
    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private $orders;

    /** @var \Magento\Sales\Model\Order\Email\Sender\OrderCommentSender */
    private $commentSender;

    /** @var \Magento\Store\Model\App\Emulation */
    private $emulation;

    /** @var \MageTips\Odoo\System\Config\Source\OdooSituation */
    private $situations;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param \Magento\Sales\Api\OrderRepositoryInterface $orders
     * @param \Magento\Sales\Model\Order\Email\Sender\OrderCommentSender $commentSender
     * @param \Magento\Store\Model\App\Emulation $emulation
     * @param \MageTips\Odoo\System\Config\Source\OdooSituation $situations
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        OrderRepositoryInterface $orders,
        OrderCommentSender $commentSender,
        Emulation $emulation,
        OdooSituation $situations,
        LoggerInterface $logger
    ) {
        $this->orders = $orders;
        $this->commentSender = $commentSender;
        $this->emulation = $emulation;
        $this->situations = $situations;
        $this->logger = $logger;
    }

    /**
     * Save the order with the new status and comment, and email the customer if the rule says so.
     *
     * @param Order $order
     * @param string $situation
     * @param string $status Empty to keep the status
     * @param StatusRule $rule
     * @param string $approvedBy The admin who approved a held change, empty if none
     * @return void
     */
    public function execute(
        Order $order,
        string $situation,
        string $status,
        StatusRule $rule,
        string $approvedBy = ''
    ): void {
        // A held change is a conflict, so approving one never emails the customer.
        $notify = $approvedBy === '' && $rule->getNotify();
        $comment = '';
        // The comment is also the record of who approved.
        if ($rule->getComment() || $approvedBy !== '') {
            $comment = $this->getComment($order, $situation, $notify, $approvedBy);
            $history = $order->addCommentToStatusHistory($comment, $status ?: false, $notify);
            $history->setIsCustomerNotified($notify);
        } elseif ($status !== '') {
            $order->setStatus($status);
        }

        $this->orders->save($order);
        if (!$notify) {
            return;
        }

        try {
            $this->commentSender->send($order, true, $comment);
        } catch (\Exception $e) {
            // The order is saved; writing it again would only add the comment twice.
            $this->logger->error('order update email failed', ['order' => $order->getIncrementId(), 'exception' => $e]);
        }
    }

    /**
     * Get the comment in the language of the order's store.
     *
     * The customer sees only a short text, never the reason or the Odoo details.
     *
     * @param Order $order
     * @param string $situation
     * @param bool $forCustomer
     * @param string $approvedBy
     * @return string
     */
    private function getComment(Order $order, string $situation, bool $forCustomer, string $approvedBy): string
    {
        $this->emulation->startEnvironmentEmulation((int)$order->getStoreId(), Area::AREA_FRONTEND, true);
        try {
            if ($forCustomer) {
                return (string)__('There is an update on your order.');
            }

            $labels = array_column($this->situations->toOptionArray(), 'label', 'value');

            $label = $labels[$situation] ?? $situation;
            if ($approvedBy !== '') {
                return (string)__('Odoo: %1 (approved by %2)', $label, $approvedBy);
            }

            return (string)__('Odoo: %1', $label);
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }
}
