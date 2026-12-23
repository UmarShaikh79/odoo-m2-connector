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

use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Html\Select;
use Magento\Payment\Helper\Data as PaymentHelper;

/**
 * Dropdown of the payment methods in one row of the journal setting.
 *
 * @since 1.0.0
 */
class PaymentMethodColumn extends Select
{
    /** @var \Magento\Payment\Helper\Data */
    private $paymentHelper;

    /**
     * @param Context $context
     * @param PaymentHelper $paymentHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        PaymentHelper $paymentHelper,
        array $data = []
    ) {
        $this->paymentHelper = $paymentHelper;
        parent::__construct($context, $data);
    }

    /**
     * Name the dropdown after its cell.
     *
     * @param string $value
     * @return $this
     */
    public function setInputName($value)
    {
        return $this->setData('name', $value);
    }

    /**
     * @inheritdoc
     */
    public function _toHtml()
    {
        if (!$this->getOptions()) {
            foreach ($this->paymentHelper->getPaymentMethodList() as $code => $title) {
                // The dropdown escapes labels itself.
                $this->addOption($code, sprintf('%s (%s)', $title ?: $code, $code));
            }
        }

        return parent::_toHtml();
    }
}
