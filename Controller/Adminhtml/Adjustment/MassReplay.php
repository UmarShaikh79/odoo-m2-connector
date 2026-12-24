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

namespace MageTips\Odoo\Controller\Adminhtml\Adjustment;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use MageTips\Odoo\Service\Export\Adjustment\ReplayAdjustmentService;

/**
 * Replays the dead rows selected in the grid.
 *
 * @since 1.0.0
 */
class MassReplay extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::log_replay';

    /** @var \MageTips\Odoo\Service\Export\Adjustment\ReplayAdjustmentService */
    private $replayer;

    /**
     * @param Context $context
     * @param ReplayAdjustmentService $replayer
     */
    public function __construct(
        Context $context,
        ReplayAdjustmentService $replayer
    ) {
        $this->replayer = $replayer;
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        $selected = $this->getRequest()->getParam('selected');
        $excluded = $this->getRequest()->getParam('excluded');
        $queued = $this->replayer->execute($selected, $excluded);
        $this->messageManager->addSuccessMessage(__('%1 entries put back in the queue.', $queued));

        /** @var Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();
        $redirect->setPath('*/*/index');

        return $redirect;
    }
}
