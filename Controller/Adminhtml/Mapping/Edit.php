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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;
use MageTips\Odoo\Service\Mapping\GetMagentoFieldsService;
use MageTips\Odoo\Service\Mapping\GetOdooFieldsService;
use Psr\Log\LoggerInterface;

/**
 * The form of one mapping.
 *
 * @since 1.0.0
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping';

    /** @var \Magento\Framework\View\Result\PageFactory */
    private $pageFactory;

    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Service\Mapping\GetMagentoFieldsService */
    private $magentoFields;

    /** @var \MageTips\Odoo\Service\Mapping\GetOdooFieldsService */
    private $odooFields;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param MappingRepositoryInterface $repository
     * @param GetMagentoFieldsService $magentoFields
     * @param GetOdooFieldsService $odooFields
     * @param LoggerInterface $logger
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        MappingRepositoryInterface $repository,
        GetMagentoFieldsService $magentoFields,
        GetOdooFieldsService $odooFields,
        LoggerInterface $logger,
        EntityMapper $entityMapper
    ) {
        $this->entityMapper = $entityMapper;
        $this->pageFactory = $pageFactory;
        $this->repository = $repository;
        $this->magentoFields = $magentoFields;
        $this->odooFields = $odooFields;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * Show the form. The dropdowns are read here, so that a connection problem can be reported.
     *
     * @return Page|Redirect
     */
    public function execute(): Page|Redirect
    {
        $entity = $this->entityMapper->map((string)$this->getRequest()->getParam('entity'));
        $id = (int)$this->getRequest()->getParam('id');
        try {
            $mapping = $id ? $this->repository->getById($id) : null;
            $magentoFields = $this->magentoFields->execute($mapping ? $mapping->getEntityType() : $entity);
            $odooFields = $this->odooFields->execute($mapping ? $mapping->getEntityType() : $entity);
        } catch (LocalizedException $e) {
            return $this->backWithError($entity, $e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('Mapping form failed: ' . $e->getMessage(), ['exception' => $e]);

            return $this->backWithError($entity, (string)__('The form could not be opened. See the Odoo log.'));
        }

        $page = $this->pageFactory->create();
        $page->setActiveMenu('MageTips_Odoo::mapping_' . ($mapping ? $mapping->getEntityType() : $entity));
        $page->getConfig()->getTitle()->prepend($mapping ? __('Edit Field Mapping') : __('New Field Mapping'));
        $form = $page->getLayout()->getBlock('magetips_odoo_mapping_edit')->getChildBlock('form');
        $form->setData('mapping', $mapping);
        $form->setData('entity', $mapping ? $mapping->getEntityType() : $entity);
        $form->setData('magento_fields', $magentoFields);
        $form->setData('odoo_fields', $odooFields);

        return $page;
    }

    /**
     * Return to the list with a message.
     *
     * @param string $entity
     * @param string $message
     * @return Redirect
     */
    private function backWithError(string $entity, string $message): Redirect
    {
        $this->messageManager->addErrorMessage($message);

        return $this->resultRedirectFactory->create()->setPath('*/*/' . MappingInterface::LIST_ACTIONS[$entity]);
    }
}
