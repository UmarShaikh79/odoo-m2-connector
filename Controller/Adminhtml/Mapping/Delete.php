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

namespace MageTips\Odoo\Controller\Adminhtml\Mapping;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Removes one mapping.
 *
 * @since 1.0.0
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping';

    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param MappingRepositoryInterface $repository
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        MappingRepositoryInterface $repository,
        LoggerInterface $logger
    ) {
        $this->repository = $repository;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * Delete and return to the list.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $id = (int)$this->getRequest()->getParam('id');
        $list = MappingInterface::ORDER;
        try {
            $mapping = $this->repository->getById($id);
            $list = $mapping->getEntityType();
            $this->repository->delete($mapping);
            $this->messageManager->addSuccessMessage(__('The mapping was deleted.'));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This mapping does not exist any more.'));
        } catch (\Exception $e) {
            $this->logger->error('Mapping could not be deleted: ' . $e->getMessage(), ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('The mapping could not be deleted. See the Odoo log.'));
        }

        $action = MappingInterface::LIST_ACTIONS[$list];

        return $this->resultRedirectFactory->create()->setPath('*/*/' . $action);
    }
}
