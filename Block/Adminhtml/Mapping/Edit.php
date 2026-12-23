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

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;
use MageTips\Odoo\Mapper\Mapping\ScopeMapper;

/**
 * Page around the mapping form, with its buttons.
 *
 * @since 1.0.0
 */
class Edit extends Container
{
    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Mapper\Mapping\ScopeMapper */
    private $scopeMapper;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param MappingRepositoryInterface $repository
     * @param ScopeMapper $scopeMapper
     * @param EntityMapper $entityMapper
     * @param array $data
     */
    public function __construct(
        Context $context,
        MappingRepositoryInterface $repository,
        ScopeMapper $scopeMapper,
        EntityMapper $entityMapper,
        array $data = []
    ) {
        $this->entityMapper = $entityMapper;
        $this->repository = $repository;
        $this->scopeMapper = $scopeMapper;
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'MageTips_Odoo';
        $this->_controller = 'adminhtml_mapping';
        parent::_construct();
        $this->buttonList->update('save', 'label', __('Save Mapping'));
        // A mapping inherited from a wider level can be overridden here, but not deleted.
        if (!$this->isOwnMapping()) {
            $this->buttonList->remove('delete');
        }
    }

    /**
     * @inheritdoc
     */
    public function getBackUrl()
    {
        $entity = $this->entityMapper->map((string)$this->getRequest()->getParam('entity'));
        $list = MappingInterface::LIST_ACTIONS[$entity];

        return $this->getUrl('*/*/' . $list, ['_current' => true, 'id' => null, 'entity' => null]);
    }

    /**
     * Is there a saved mapping of this level?
     *
     * @return bool
     */
    private function isOwnMapping(): bool
    {
        $id = (int)$this->getRequest()->getParam('id');
        if (!$id) {
            return false;
        }

        try {
            $mapping = $this->repository->getById($id);
        } catch (NoSuchEntityException $e) {
            return false;
        }

        $scope = $this->scopeMapper->map($this->getRequest());

        return $mapping->getScope() === $scope->getScope() && $mapping->getScopeId() === $scope->getScopeId();
    }
}
