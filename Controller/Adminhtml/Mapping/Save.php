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

namespace MageTips\Odoo\Controller\Adminhtml\Mapping;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Exception\LocalizedException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;
use MageTips\Odoo\Service\Mapping\StoreMappingService;
use Psr\Log\LoggerInterface;

/**
 * Saves the mapping form.
 *
 * @since 1.0.0
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping';

    /** @var \MageTips\Odoo\Service\Mapping\StoreMappingService */
    private $storeMapping;

    /** @var \Magento\Framework\App\Request\DataPersistorInterface */
    private $dataPersistor;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param StoreMappingService $storeMapping
     * @param DataPersistorInterface $dataPersistor
     * @param LoggerInterface $logger
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        Context $context,
        StoreMappingService $storeMapping,
        DataPersistorInterface $dataPersistor,
        LoggerInterface $logger,
        EntityMapper $entityMapper
    ) {
        $this->entityMapper = $entityMapper;
        $this->storeMapping = $storeMapping;
        $this->dataPersistor = $dataPersistor;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * Save and return to the list of the same level.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $post = (array)$this->getRequest()->getPostValue();
        $redirect = $this->resultRedirectFactory->create();
        $entity = (string)($post['entity_type'] ?? '');
        try {
            $this->storeMapping->execute($post);
        } catch (LocalizedException $e) {
            return $this->backToForm($redirect, $post, $e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('Mapping could not be saved: ' . $e->getMessage(), ['exception' => $e]);

            return $this->backToForm($redirect, $post, (string)__('The mapping could not be saved. See the Odoo log.'));
        }

        $this->messageManager->addSuccessMessage(__('The mapping was saved.'));

        $list = MappingInterface::LIST_ACTIONS[$this->entityMapper->map($entity)];

        return $redirect->setPath('*/*/' . $list, $this->levelParams($post));
    }

    /**
     * Show the form again with what was typed.
     *
     * @param Redirect $redirect
     * @param array $post
     * @param string $message
     * @return Redirect
     */
    private function backToForm(Redirect $redirect, array $post, string $message): Redirect
    {
        $this->messageManager->addErrorMessage($message);
        $this->dataPersistor->set('magetips_odoo_mapping', $post);
        $params = ['entity' => (string)($post['entity_type'] ?? '')] + $this->levelParams($post);
        if (!empty($post['entity_id'])) {
            $params['id'] = (int)$post['entity_id'];
        }

        return $redirect->setPath('*/*/edit', $params);
    }

    /**
     * Keep the store level in the address.
     *
     * @param array $post
     * @return array
     */
    private function levelParams(array $post): array
    {
        $scope = $post['scope'] ?? '';
        if ($scope === MappingInterface::STORE_LEVEL) {
            return ['store' => (int)$post['scope_id']];
        }

        if ($scope === MappingInterface::WEBSITE_LEVEL) {
            return ['website' => (int)$post['scope_id']];
        }

        return [];
    }
}
