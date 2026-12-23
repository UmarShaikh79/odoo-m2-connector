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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;
use MageTips\Odoo\Mapper\Mapping\ScopeMapper;
use MageTips\Odoo\Service\Mapping\ExportCsvService;

/**
 * Downloads the mappings of the open level.
 *
 * @since 1.0.0
 */
class Export extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping';

    /** @var \Magento\Framework\App\Response\Http\FileFactory */
    private $fileFactory;

    /** @var \MageTips\Odoo\Service\Mapping\ExportCsvService */
    private $exportCsv;

    /** @var \MageTips\Odoo\Mapper\Mapping\ScopeMapper */
    private $scopeMapper;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param FileFactory $fileFactory
     * @param ExportCsvService $exportCsv
     * @param ScopeMapper $scopeMapper
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        Context $context,
        FileFactory $fileFactory,
        ExportCsvService $exportCsv,
        ScopeMapper $scopeMapper,
        EntityMapper $entityMapper
    ) {
        $this->entityMapper = $entityMapper;
        $this->fileFactory = $fileFactory;
        $this->exportCsv = $exportCsv;
        $this->scopeMapper = $scopeMapper;
        parent::__construct($context);
    }

    /**
     * Send the file.
     *
     * @return ResponseInterface
     */
    public function execute(): ResponseInterface
    {
        $entity = $this->entityMapper->map((string)$this->getRequest()->getParam('entity'));
        $scope = $this->scopeMapper->map($this->getRequest());
        $content = $this->exportCsv->execute($entity, $scope);
        $name = sprintf('odoo_%s_mapping_%s_%d.csv', $entity, $scope->getScope(), $scope->getScopeId());

        return $this->fileFactory->create($name, $content, DirectoryList::VAR_DIR, 'text/csv');
    }
}
