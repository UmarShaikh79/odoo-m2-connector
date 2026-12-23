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

namespace MageTips\Odoo\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Edit, override and delete links. Locked rows have none.
 *
 * @since 1.0.0
 */
class MappingActions extends Column
{
    /** @var \Magento\Framework\UrlInterface */
    private $urlBuilder;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource): array
    {
        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            if ($item['is_locked']) {
                continue;
            }

            $dataSource['data']['items'][$index][$this->getData('name')] = $this->getLinks($item);
        }

        return $dataSource;
    }

    /**
     * Get the links of one row. Only a mapping of the open level can be deleted.
     *
     * @param array $item
     * @return array
     */
    private function getLinks(array $item): array
    {
        $params = ['entity' => $item['entity_type'], 'id' => $item['entity_id']];
        foreach (['store', 'website'] as $param) {
            $value = (int)$this->getContext()->getRequestParam($param);
            if ($value) {
                $params[$param] = $value;
            }
        }

        $editUrl = $this->urlBuilder->getUrl('magetips_odoo/mapping/edit', $params);
        if (!$item['is_own_level']) {
            return ['override' => ['href' => $editUrl, 'label' => __('Override here')]];
        }

        return [
            'edit' => ['href' => $editUrl, 'label' => __('Edit')],
            'delete' => [
                'href' => $this->urlBuilder->getUrl('magetips_odoo/mapping/delete', ['id' => $item['entity_id']]),
                'label' => __('Delete'),
                'post' => true,
                'confirm' => [
                    'title' => __('Delete mapping'),
                    'message' => __('Delete the mapping of %1?', $item['odoo_field']),
                ],
            ],
        ];
    }
}
