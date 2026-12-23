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

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;

/**
 * Setting with one row per payment method and its Odoo journal.
 *
 * @since 1.0.0
 */
class PaymentJournals extends AbstractFieldArray
{
    /** @var PaymentMethodColumn|null */
    private $methodColumn;

    /**
     * @inheritdoc
     */
    protected function _prepareToRender()
    {
        $this->addColumn('method', ['label' => __('Payment method'), 'renderer' => $this->getMethodColumn()]);
        $this->addColumn('journal', ['label' => __('Odoo journal code'), 'class' => 'required-entry']);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add payment method');
    }

    /**
     * @inheritdoc
     */
    protected function _prepareArrayRow(DataObject $row)
    {
        $method = (string)$row->getData('method');
        if ($method === '') {
            return;
        }

        $hash = $this->getMethodColumn()->calcOptionHash($method);
        $row->setData('option_extra_attrs', ['option_' . $hash => 'selected="selected"']);
    }

    /**
     * Get the dropdown, created once.
     *
     * @return PaymentMethodColumn
     */
    private function getMethodColumn(): PaymentMethodColumn
    {
        return $this->methodColumn ??= $this->getLayout()->createBlock(
            PaymentMethodColumn::class,
            '',
            ['data' => ['is_render_to_js_template' => true]]
        );
    }
}
