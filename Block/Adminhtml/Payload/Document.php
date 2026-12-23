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
use MageTips\Odoo\Data\PayloadView\Document as PayloadDocument;
use MageTips\Odoo\Mapper\Payload\PayloadViewMapper;

/**
 * Shows one payload as values and tables, with the JSON folded away.
 *
 * @since 1.0.0
 */
class Document extends Template
{
    /** @var string */
    protected $_template = 'MageTips_Odoo::payload/document.phtml';

    /** @var \MageTips\Odoo\Mapper\Payload\PayloadViewMapper */
    private $mapper;

    /**
     * @param Context $context
     * @param PayloadViewMapper $mapper
     * @param array $data
     */
    public function __construct(
        Context $context,
        PayloadViewMapper $mapper,
        array $data = []
    ) {
        $this->mapper = $mapper;
        parent::__construct($context, $data);
    }

    /**
     * Get the payload that was passed in as "payload".
     *
     * @return PayloadDocument
     */
    public function getDocument(): PayloadDocument
    {
        return $this->mapper->map((array)$this->getData('payload'));
    }
}
