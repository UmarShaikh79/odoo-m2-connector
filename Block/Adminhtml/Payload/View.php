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

namespace MageTips\Odoo\Block\Adminhtml\Payload;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Api\Data\PayloadLogInterface;
use MageTips\Odoo\Api\PayloadLogRepositoryInterface;

/**
 * Shows one stored payload.
 *
 * @since 1.0.0
 */
class View extends Template
{
    /** @var \MageTips\Odoo\Api\PayloadLogRepositoryInterface */
    private $repository;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /**
     * @param Context $context
     * @param PayloadLogRepositoryInterface $repository
     * @param Json $json
     * @param array $data
     */
    public function __construct(
        Context $context,
        PayloadLogRepositoryInterface $repository,
        Json $json,
        array $data = []
    ) {
        $this->repository = $repository;
        $this->json = $json;
        parent::__construct($context, $data);
    }

    /**
     * Get the requested record, or null if it does not exist (any more).
     *
     * @return PayloadLogInterface|null
     */
    public function getRecord(): ?PayloadLogInterface
    {
        try {
            return $this->repository->getById((int)$this->getRequest()->getParam('id'));
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * Get the payload as values and tables. Text that is not JSON is shown as it is.
     *
     * @param PayloadLogInterface $record
     * @return string
     */
    public function getPayloadHtml(PayloadLogInterface $record): string
    {
        $payload = (string)$record->getPayload();
        try {
            $data = $this->json->unserialize($payload);
        } catch (\InvalidArgumentException) {
            return '<pre>' . $this->_escaper->escapeHtml($payload) . '</pre>';
        }

        $block = $this->getLayout()->createBlock(Document::class);
        $block->setData('payload', (array)$data);

        return $block->toHtml();
    }
}
