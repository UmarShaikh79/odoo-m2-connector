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

namespace MageTips\Odoo\Controller\Adminhtml\Log;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Service\Export\Order\ReplayOrderService;
use Psr\Log\LoggerInterface;

/**
 * Replays one dead export.
 *
 * Admin URLs carry the secret key, which protects this GET request from CSRF.
 *
 * @since 1.0.0
 */
class Replay extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::log_replay';

    /** @var \MageTips\Odoo\Api\MessageLogRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Service\Export\Order\ReplayOrderService */
    private $replayer;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param MessageLogRepositoryInterface $repository
     * @param ReplayOrderService $replayer
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        MessageLogRepositoryInterface $repository,
        ReplayOrderService $replayer,
        LoggerInterface $logger
    ) {
        $this->repository = $repository;
        $this->replayer = $replayer;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        $entityId = (int)$this->getRequest()->getParam('id');
        try {
            $this->replay($entityId);
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage(__('Log entry not found.'));
        } catch (\Exception $e) {
            $this->logger->error('replay failed', ['log_id' => $entityId, 'exception' => $e]);
            $this->messageManager->addErrorMessage(__('The order could not be replayed. See the Odoo log.'));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }

    /**
     * Replay one dead order and tell the admin what happened.
     *
     * @param int $entityId
     * @return void
     * @throws NoSuchEntityException
     */
    private function replay(int $entityId): void
    {
        $order = $this->repository->getById($entityId);

        if ($order->getStatus() !== MessageLogInterface::DEAD) {
            $this->messageManager->addNoticeMessage(__(
                'Order %1 is not dead (status: %2); nothing to replay.',
                $order->getIncrementId(),
                $order->getStatus()
            ));
            return;
        }

        if ($this->replayer->replay($order)) {
            $this->messageManager->addSuccessMessage(
                __('Order %1 was put back in the queue.', $order->getIncrementId())
            );
            return;
        }

        $this->messageManager->addWarningMessage(__(
            'Order %1 is saved as pending: the broker is unreachable. '
            . 'It will be published by the next requeue run.',
            $order->getIncrementId()
        ));
    }
}
