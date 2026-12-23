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
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;

/**
 * A button above a mapping grid. It keeps the entity and the store level.
 *
 * @since 1.0.0
 */
abstract class GridButton implements ButtonProviderInterface
{
    /** @var \Magento\Framework\UrlInterface */
    private $urlBuilder;

    /** @var \Magento\Framework\App\Request\Http */
    private $request;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param UrlInterface $urlBuilder
     * @param Http $request
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        UrlInterface $urlBuilder,
        Http $request,
        EntityMapper $entityMapper
    ) {
        $this->entityMapper = $entityMapper;
        $this->urlBuilder = $urlBuilder;
        $this->request = $request;
    }

    /**
     * Get the address of a mapping page.
     *
     * @param string $action
     * @return string
     */
    protected function getPageUrl(string $action): string
    {
        $params = ['entity' => $this->entityMapper->map((string)$this->request->getActionName())];
        foreach (['store', 'website'] as $param) {
            $value = (int)$this->request->getParam($param);
            if ($value) {
                $params[$param] = $value;
            }
        }

        return $this->urlBuilder->getUrl('magetips_odoo/mapping/' . $action, $params);
    }

    /**
     * Describe a button that opens a mapping page.
     *
     * @param Phrase $label
     * @param string $action
     * @param int $sortOrder
     * @param string $class
     * @return array
     */
    protected function getLinkButton(Phrase $label, string $action, int $sortOrder, string $class = ''): array
    {
        return [
            'label' => $label,
            'class' => $class,
            'sort_order' => $sortOrder,
            'on_click' => sprintf("location.href = '%s';", $this->getPageUrl($action)),
        ];
    }
}
