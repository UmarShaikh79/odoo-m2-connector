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

namespace MageTips\Odoo\Block\Adminhtml\Mapping;

use Magento\Framework\App\Request\Http;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;

/**
 * Opens the payload preview, for users who may see it.
 *
 * @since 1.0.0
 */
class PreviewButton extends GridButton
{
    /** @var \Magento\Framework\AuthorizationInterface */
    private $authorization;

    /**
     * @param UrlInterface $urlBuilder
     * @param Http $request
     * @param AuthorizationInterface $authorization
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        UrlInterface $urlBuilder,
        Http $request,
        AuthorizationInterface $authorization,
        EntityMapper $entityMapper
    ) {
        $this->authorization = $authorization;
        parent::__construct($urlBuilder, $request, $entityMapper);
    }

    /**
     * @inheritdoc
     */
    public function getButtonData()
    {
        if (!$this->authorization->isAllowed('MageTips_Odoo::mapping_preview')) {
            return [];
        }

        return $this->getLinkButton(__('Preview payload'), 'preview', 10);
    }
}
