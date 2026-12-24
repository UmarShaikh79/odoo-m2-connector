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

namespace MageTips\Odoo\Block\Adminhtml\System\Config;

use MageTips\Odoo\System\Config\Source\OdooSituation;
use MageTips\Odoo\System\Config\Source\SyncAction;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;
use Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory;

/**
 * Setting with one row per Odoo situation.
 *
 * @since 1.0.0
 */
class StatusRules extends AbstractFieldArray
{
    /** @var \MageTips\Odoo\System\Config\Source\OdooSituation */
    private $situations;

    /** @var \MageTips\Odoo\System\Config\Source\SyncAction */
    private $actions;

    /** @var \Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory */
    private $statusCollectionFactory;

    /** @var OptionColumn[] */
    private $columnBlocks = [];

    /**
     * @param Context $context
     * @param OdooSituation $situations
     * @param SyncAction $actions
     * @param CollectionFactory $statusCollectionFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        OdooSituation $situations,
        SyncAction $actions,
        CollectionFactory $statusCollectionFactory,
        array $data = []
    ) {
        $this->situations = $situations;
        $this->actions = $actions;
        $this->statusCollectionFactory = $statusCollectionFactory;
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareToRender()
    {
        $this->addColumn('situation', ['label' => __('In Odoo'), 'renderer' => $this->getColumnBlock('situation')]);
        $this->addColumn('action', ['label' => __('Action'), 'renderer' => $this->getColumnBlock('action')]);
        $this->addColumn('status', ['label' => __('Magento status'), 'renderer' => $this->getColumnBlock('status')]);
        $this->addColumn('comment', ['label' => __('Add comment'), 'renderer' => $this->getColumnBlock('comment')]);
        $this->addColumn('notify', ['label' => __('Email customer'), 'renderer' => $this->getColumnBlock('notify')]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add rule');
    }

    /**
     * @inheritdoc
     */
    protected function _prepareArrayRow(DataObject $row)
    {
        $selected = [];
        foreach (['situation', 'action', 'status', 'comment', 'notify'] as $name) {
            $hash = $this->getColumnBlock($name)->calcOptionHash((string)$row->getData($name));
            $selected['option_' . $hash] = 'selected="selected"';
        }

        $row->setData('option_extra_attrs', $selected);
    }

    /**
     * Get the dropdown of one column, created once.
     *
     * @param string $name
     * @return OptionColumn
     */
    private function getColumnBlock(string $name): OptionColumn
    {
        if (isset($this->columnBlocks[$name])) {
            return $this->columnBlocks[$name];
        }

        $block = $this->getLayout()->createBlock(
            OptionColumn::class,
            '',
            ['data' => ['is_render_to_js_template' => true]]
        );
        $block->setOptions($this->getColumnOptions($name));
        $this->columnBlocks[$name] = $block;

        return $block;
    }

    /**
     * Get the choices of one column.
     *
     * @param string $name
     * @return array
     */
    private function getColumnOptions(string $name): array
    {
        if ($name === 'situation') {
            return $this->situations->toOptionArray();
        }

        if ($name === 'action') {
            return $this->actions->toOptionArray();
        }

        $yes = ['value' => '1', 'label' => __('Yes')];
        $no = ['value' => '0', 'label' => __('No')];
        // The first choice is what a new row starts with.
        if ($name === 'comment') {
            return [$yes, $no];
        }

        if ($name === 'notify') {
            return [$no, $yes];
        }

        // Read each time, so a status added in Magento appears here.
        $statuses = $this->statusCollectionFactory->create()->toOptionArray();

        return array_merge([['value' => '', 'label' => __('Keep as it is')]], $statuses);
    }
}
