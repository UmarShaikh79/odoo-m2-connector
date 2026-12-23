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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;

/**
 * The CSV upload form.
 *
 * @since 1.0.0
 */
class Import extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping';

    /** @var \Magento\Framework\View\Result\PageFactory */
    private $pageFactory;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        EntityMapper $entityMapper
    ) {
        $this->entityMapper = $entityMapper;
        $this->pageFactory = $pageFactory;
        parent::__construct($context);
    }

    /**
     * Show the form.
     *
     * @return Page
     */
    public function execute(): Page
    {
        $page = $this->pageFactory->create();
        $entity = $this->entityMapper->map((string)$this->getRequest()->getParam('entity'));
        $page->setActiveMenu('MageTips_Odoo::mapping_' . $entity);
        $page->getConfig()->getTitle()->prepend(__('Import Mappings'));

        return $page;
    }
}
