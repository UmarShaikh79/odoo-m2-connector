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

use Magento\Backend\Block\Template;
use MageTips\Odoo\Block\Adminhtml\Payload\Document;
use MageTips\Odoo\Data\Mapping\PayloadPreview;

/**
 * Data of the payload preview. The controller passes the preview in.
 *
 * @since 1.0.0
 */
class Preview extends Template
{
    /**
     * Get the titled payloads as HTML.
     *
     * @return array<string, string>
     */
    public function getSections(): array
    {
        /** @var PayloadPreview|null $preview */
        $preview = $this->getData('preview');
        if (!$preview) {
            return [];
        }

        return [
            (string)__('Order (sale.order)') => $this->getPayloadHtml($preview->getSaleOrder()),
            (string)__('Payment (empty: none is created)') => $this->getPayloadHtml($preview->getPayment()),
            (string)__('Added to the billing address contact') => $this->getPayloadHtml(
                $preview->getBillingAddress()
            ),
            (string)__('Added to the delivery address contact') => $this->getPayloadHtml(
                $preview->getShippingAddress()
            ),
            (string)__('New customer (res.partner)') => $this->getPayloadHtml($preview->getNewCustomer()),
            (string)__('Written to a customer already in Odoo') => $this->getPayloadHtml(
                $preview->getExistingCustomer()
            ),
        ];
    }

    /**
     * Render one payload.
     *
     * @param array $values
     * @return string
     */
    private function getPayloadHtml(array $values): string
    {
        $block = $this->getLayout()->createBlock(Document::class);
        $block->setData('payload', $values);

        return $block->toHtml();
    }
}
