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

namespace MageTips\Odoo\Controller\Adminhtml\StatusChange;

use Magento\Backend\App\Action;
use Magento\Backend\Model\View\Result\Redirect;

/**
 * Shared parts of the actions on held changes.
 *
 * @since 1.0.0
 */
abstract class AbstractReview extends Action
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::status_review';

    /**
     * Get the name of the signed-in admin.
     *
     * @return string
     */
    protected function getUserName(): string
    {
        return (string)$this->_auth->getUser()->getUserName();
    }

    /**
     * Go back to the list.
     *
     * @return Redirect
     */
    protected function redirectToList(): Redirect
    {
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
