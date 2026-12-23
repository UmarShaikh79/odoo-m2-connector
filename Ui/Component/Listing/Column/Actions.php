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
use MageTips\Odoo\Api\Data\MessageLogInterface;

/**
 * Adds the Replay action to dead rows in the grid.
 *
 * @since 1.0.0
 */
class Actions extends Column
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
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        foreach ($dataSource['data']['items'] as &$item) {
            if (($item['status'] ?? '') !== MessageLogInterface::DEAD) {
                continue; // only dead exports can be replayed from the grid
            }
            $item[$this->getData('name')]['replay'] = [
                'href' => $this->urlBuilder->getUrl('magetips_odoo/log/replay', ['id' => $item['entity_id']]),
                'label' => __('Replay'),
                'confirm' => [
                    'title' => __('Replay order %1', $item['increment_id']),
                    'message' => __('Put this order back in the queue for Odoo?'),
                ],
            ];
        }
        return $dataSource;
    }
}
