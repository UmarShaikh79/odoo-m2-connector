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
use MageTips\Odoo\Service\Review\CheckAgainService;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Ui\Component\MassAction\Filter;
use Psr\Log\LoggerInterface;

/**
 * Checks the selected held changes again.
 *
 * @since 1.0.0
 */
class MassCheckAgain extends AbstractReview implements HttpPostActionInterface
{
    /** @var \Magento\Ui\Component\MassAction\Filter */
    private $filter;

    /** @var \Magento\Framework\Data\Collection\AbstractDb */
    private $collection;

    /** @var \MageTips\Odoo\Service\Review\CheckAgainService */
    private $checkAgain;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param \Magento\Ui\Component\MassAction\Filter $filter
     * @param \Magento\Framework\Data\Collection\AbstractDb $collection
     * @param \MageTips\Odoo\Service\Review\CheckAgainService $checkAgain
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Filter $filter,
        AbstractDb $collection,
        CheckAgainService $checkAgain,
        LoggerInterface $logger
    ) {
        $this->filter = $filter;
        $this->collection = $collection;
        $this->checkAgain = $checkAgain;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        try {
            $ids = $this->filter->getCollection($this->collection)->getAllIds();
            $checked = $this->checkAgain->execute($ids);
            $this->messageManager->addSuccessMessage(__('%1 order(s) checked again.', $checked));
        } catch (OrderSyncException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('mass check again failed', ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('The order could not be checked. See the Odoo log.'));
        }

        return $this->redirectToList();
    }
}
