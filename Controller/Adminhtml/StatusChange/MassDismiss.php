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

namespace MageTips\Odoo\Controller\Adminhtml\StatusChange;

use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Service\Review\DismissChangeService;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Ui\Component\MassAction\Filter;
use Psr\Log\LoggerInterface;

/**
 * Dismisses the selected held changes.
 *
 * @since 1.0.0
 */
class MassDismiss extends AbstractReview implements HttpPostActionInterface
{
    /** @var \Magento\Ui\Component\MassAction\Filter */
    private $filter;

    /** @var \Magento\Framework\Data\Collection\AbstractDb */
    private $collection;

    /** @var \MageTips\Odoo\Service\Review\DismissChangeService */
    private $dismiss;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param \Magento\Ui\Component\MassAction\Filter $filter
     * @param \Magento\Framework\Data\Collection\AbstractDb $collection
     * @param \MageTips\Odoo\Service\Review\DismissChangeService $dismiss
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Filter $filter,
        AbstractDb $collection,
        DismissChangeService $dismiss,
        LoggerInterface $logger
    ) {
        $this->filter = $filter;
        $this->collection = $collection;
        $this->dismiss = $dismiss;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        $dismissed = 0;
        $skipped = 0;
        try {
            foreach ($this->filter->getCollection($this->collection)->getAllIds() as $id) {
                try {
                    $this->dismiss->execute((int)$id, $this->getUserName());
                    $dismissed++;
                } catch (OrderSyncException) {
                    $skipped++;
                }
            }
        } catch (\Exception $e) {
            $this->logger->error('mass dismiss failed', ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('The changes could not be dismissed. See the Odoo log.'));
        }

        if ($dismissed) {
            $this->messageManager->addSuccessMessage(__('%1 change(s) dismissed.', $dismissed));
        }

        if ($skipped) {
            $this->messageManager->addNoticeMessage(__('%1 selected change(s) were skipped: not held.', $skipped));
        }

        return $this->redirectToList();
    }
}
