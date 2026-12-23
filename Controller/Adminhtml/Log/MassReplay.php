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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use MageTips\Odoo\Api\Data\MessageLogInterface;
use MageTips\Odoo\Model\ResourceModel\MessageLogCollectionFactory;
use MageTips\Odoo\Repository\Mapper\MessageLogMapper;
use MageTips\Odoo\Service\Export\Order\ReplayOrderService;
use Psr\Log\LoggerInterface;

/**
 * Replays the dead exports selected in the grid.
 *
 * @since 1.0.0
 */
class MassReplay extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::log_replay';

    /** @var \Magento\Ui\Component\MassAction\Filter */
    private $filter;

    /** @var \MageTips\Odoo\Model\ResourceModel\MessageLogCollectionFactory */
    private $collectionFactory;

    /** @var \MageTips\Odoo\Repository\Mapper\MessageLogMapper */
    private $mapper;

    /** @var \MageTips\Odoo\Service\Export\Order\ReplayOrderService */
    private $replayer;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param MessageLogCollectionFactory $collectionFactory
     * @param MessageLogMapper $mapper
     * @param ReplayOrderService $replayer
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Filter $filter,
        MessageLogCollectionFactory $collectionFactory,
        MessageLogMapper $mapper,
        ReplayOrderService $replayer,
        LoggerInterface $logger
    ) {
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->mapper = $mapper;
        $this->replayer = $replayer;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        try {
            $this->replaySelected();
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('mass replay failed', ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('The orders could not be replayed. See the Odoo log.'));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }

    /**
     * Replay every selected order that is dead and report the totals.
     *
     * @return void
     * @throws LocalizedException
     */
    private function replaySelected(): void
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());
        $totals = ['queued' => 0, 'waiting' => 0, 'skipped' => 0, 'failed' => 0];
        foreach ($collection as $entry) {
            $totals[$this->replayOne($this->mapper->map($entry))]++;
        }

        $this->report($totals);
    }

    /**
     * Replay one order. A problem with it must not stop the others.
     *
     * @param MessageLogInterface $order
     * @return string queued, waiting, skipped or failed
     */
    private function replayOne(MessageLogInterface $order): string
    {
        if ($order->getStatus() !== MessageLogInterface::DEAD) {
            return 'skipped';
        }

        try {
            $published = $this->replayer->replay($order);
        } catch (\Exception $e) {
            $this->logger->error('replay failed', ['order' => $order->getIncrementId(), 'exception' => $e]);
            return 'failed';
        }

        if (!$published) {
            return 'waiting';
        }

        return 'queued';
    }

    /**
     * Tell the admin what happened.
     *
     * @param int[] $totals
     * @return void
     */
    private function report(array $totals): void
    {
        if ($totals['queued']) {
            $this->messageManager->addSuccessMessage(__('%1 order(s) put back in the queue.', $totals['queued']));
        }

        if ($totals['waiting']) {
            $this->messageManager->addWarningMessage(
                __('%1 order(s) saved as pending because the broker is unreachable.', $totals['waiting'])
            );
        }

        if ($totals['skipped']) {
            $this->messageManager->addNoticeMessage(
                __('%1 selected order(s) were skipped because they are not dead.', $totals['skipped'])
            );
        }

        if ($totals['failed']) {
            $this->messageManager->addErrorMessage(
                __('%1 order(s) could not be replayed. See the Odoo log.', $totals['failed'])
            );
        }
    }
}
