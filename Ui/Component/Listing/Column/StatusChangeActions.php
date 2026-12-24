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

use MageTips\Odoo\System\Config\Source\ApplyState;
use MageTips\Odoo\System\Config\Source\SyncResult;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Adds the actions on held changes to the grid.
 *
 * @since 1.0.0
 */
class StatusChangeActions extends Column
{
    /** @var \Magento\Framework\UrlInterface */
    private $urlBuilder;

    /** @var \Magento\Framework\AuthorizationInterface */
    private $authorization;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param \Magento\Framework\UrlInterface $urlBuilder
     * @param \Magento\Framework\AuthorizationInterface $authorization
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        AuthorizationInterface $authorization,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        $this->authorization = $authorization;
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

        if (!$this->authorization->isAllowed('MageTips_Odoo::status_review')) {
            return $dataSource;
        }

        foreach ($dataSource['data']['items'] as &$item) {
            if (($item['result'] ?? '') !== SyncResult::HOLD) {
                continue;
            }

            $item[$this->getData('name')] = $this->getActions($item);
        }

        return $dataSource;
    }

    /**
     * Get the actions of one held row.
     *
     * @param array $item
     * @return array
     */
    private function getActions(array $item): array
    {
        $actions = [
            'check_again' => $this->getAction($item, 'checkAgain', __('Check again'), __('Read this order from Odoo?')),
        ];
        // Only a change that an "Update order" rule waits to write can be approved.
        if (in_array($item['apply_state'] ?? '', [ApplyState::WAITING, ApplyState::FAILED], true)) {
            $actions['approve'] = $this->getAction(
                $item,
                'approve',
                __('Approve'),
                __('Write the comment to the order despite the conflict? The customer is not emailed.')
            );
        }

        $actions['dismiss'] = $this->getAction(
            $item,
            'dismiss',
            __('Dismiss'),
            __('Close this change without touching the order?')
        );

        return $actions;
    }

    /**
     * Build one action that is sent as a form post.
     *
     * @param array $item
     * @param string $path
     * @param Phrase $label
     * @param Phrase $message
     * @return array
     */
    private function getAction(array $item, string $path, Phrase $label, Phrase $message): array
    {
        return [
            'href' => $this->urlBuilder->getUrl('magetips_odoo/statusChange/' . $path, ['id' => $item['entity_id']]),
            'label' => $label,
            'post' => true,
            'confirm' => ['title' => __('Order %1', $item['increment_id']), 'message' => $message],
        ];
    }
}
