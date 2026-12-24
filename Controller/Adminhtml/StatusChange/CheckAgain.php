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
use Psr\Log\LoggerInterface;

/**
 * Checks one held change again.
 *
 * @since 1.0.0
 */
class CheckAgain extends AbstractReview implements HttpPostActionInterface
{
    /** @var \MageTips\Odoo\Service\Review\CheckAgainService */
    private $checkAgain;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param \MageTips\Odoo\Service\Review\CheckAgainService $checkAgain
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        CheckAgainService $checkAgain,
        LoggerInterface $logger
    ) {
        $this->checkAgain = $checkAgain;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        $id = (int)$this->getRequest()->getParam('id');
        try {
            $this->checkAgain->execute([$id]);
            $this->messageManager->addSuccessMessage(__('The order was checked again.'));
        } catch (OrderSyncException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('check again failed', ['change_id' => $id, 'exception' => $e]);
            $this->messageManager->addErrorMessage(__('The order could not be checked. See the Odoo log.'));
        }

        return $this->redirectToList();
    }
}
