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

namespace MageTips\Odoo\Controller\Adminhtml\Payload;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use MageTips\Odoo\Api\PayloadLogRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Admin page with one stored payload.
 *
 * @since 1.0.0
 */
class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::payload';

    /** @var \Magento\Framework\View\Result\PageFactory */
    private $pageFactory;

    /** @var \MageTips\Odoo\Api\PayloadLogRepositoryInterface */
    private $repository;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param PayloadLogRepositoryInterface $repository
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        PayloadLogRepositoryInterface $repository,
        LoggerInterface $logger
    ) {
        $this->pageFactory = $pageFactory;
        $this->repository = $repository;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Page|Redirect
    {
        $entityId = (int)$this->getRequest()->getParam('id');
        try {
            $this->repository->getById($entityId);
        } catch (NoSuchEntityException) {
            return $this->backWithError((string)__('This payload does not exist any more.'));
        } catch (\Exception $e) {
            $this->logger->error('payload could not be read', ['id' => $entityId, 'exception' => $e]);
            return $this->backWithError((string)__('The payload could not be read. See the Odoo log.'));
        }

        $page = $this->pageFactory->create();
        $page->setActiveMenu('MageTips_Odoo::payload');
        $page->getConfig()->getTitle()->prepend(__('Odoo Payload'));

        return $page;
    }

    /**
     * Go back to the list with an error.
     *
     * @param string $message
     * @return Redirect
     */
    private function backWithError(string $message): Redirect
    {
        $this->messageManager->addErrorMessage($message);

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
