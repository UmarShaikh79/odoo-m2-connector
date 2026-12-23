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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use MageTips\Odoo\Data\Mapping\PayloadPreview;
use MageTips\Odoo\Service\Mapping\PreviewPayloadService;
use Psr\Log\LoggerInterface;

/**
 * Shows what an export of one order would send.
 *
 * @since 1.0.0
 */
class Preview extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping_preview';

    /** @var \Magento\Framework\View\Result\PageFactory */
    private $pageFactory;

    /** @var \MageTips\Odoo\Service\Mapping\PreviewPayloadService */
    private $previewPayload;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param PreviewPayloadService $previewPayload
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        PreviewPayloadService $previewPayload,
        LoggerInterface $logger
    ) {
        $this->pageFactory = $pageFactory;
        $this->previewPayload = $previewPayload;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * Show the form, and the preview once an order number is given.
     *
     * @return Page
     */
    public function execute(): Page
    {
        $incrementId = trim((string)$this->getRequest()->getParam('increment_id'));
        $preview = $incrementId === '' ? null : $this->preview($incrementId);
        $page = $this->pageFactory->create();
        $page->setActiveMenu('MageTips_Odoo::mapping_order');
        $page->getConfig()->getTitle()->prepend(__('Payload Preview'));
        $block = $page->getLayout()->getBlock('magetips_odoo_mapping_preview');
        $block->setData('increment_id', $incrementId);
        $block->setData('preview', $preview);

        return $page;
    }

    /**
     * Build the preview. A problem is shown, because it would also stop the export.
     *
     * @param string $incrementId
     * @return PayloadPreview|null
     */
    private function preview(string $incrementId): ?PayloadPreview
    {
        try {
            return $this->previewPayload->execute($incrementId);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('Payload preview failed: ' . $e->getMessage(), ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('The preview could not be built. See the Odoo log.'));
        }

        return null;
    }
}
