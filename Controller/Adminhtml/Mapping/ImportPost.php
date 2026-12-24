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
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Csv;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\EntityMapper;
use MageTips\Odoo\Mapper\Mapping\ScopeMapper;
use MageTips\Odoo\Service\Mapping\ImportCsvService;
use Psr\Log\LoggerInterface;

/**
 * Checks or imports the uploaded CSV.
 *
 * @since 1.0.0
 */
class ImportPost extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageTips_Odoo::mapping';

    /** @var \Magento\Framework\File\Csv */
    private $csv;

    /** @var \MageTips\Odoo\Service\Mapping\ImportCsvService */
    private $importCsv;

    /** @var \MageTips\Odoo\Mapper\Mapping\ScopeMapper */
    private $scopeMapper;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /** @var \MageTips\Odoo\Mapper\Mapping\EntityMapper */
    private $entityMapper;

    /**
     * @param Context $context
     * @param Csv $csv
     * @param ImportCsvService $importCsv
     * @param ScopeMapper $scopeMapper
     * @param LoggerInterface $logger
     * @param EntityMapper $entityMapper
     */
    public function __construct(
        Context $context,
        Csv $csv,
        ImportCsvService $importCsv,
        ScopeMapper $scopeMapper,
        LoggerInterface $logger,
        EntityMapper $entityMapper
    ) {
        $this->entityMapper = $entityMapper;
        $this->csv = $csv;
        $this->importCsv = $importCsv;
        $this->scopeMapper = $scopeMapper;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /** Far more than any mapping file needs. */
    private const MAX_BYTES = 1048576;

    /**
     * Import and report.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $entity = $this->entityMapper->map((string)$this->getRequest()->getParam('entity'));
        $scope = $this->scopeMapper->map($this->getRequest());
        $checkOnly = (bool)$this->getRequest()->getParam('check_only');
        $redirect = $this->resultRedirectFactory->create();
        try {
            $lines = $this->csv->getData($this->getUploadedPath());
            $result = $this->importCsv->execute($lines, $entity, $scope, $checkOnly);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $redirect->setPath('*/*/import', ['_current' => true]);
        } catch (\Exception $e) {
            $this->logger->error('Mapping import failed: ' . $e->getMessage(), ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('The file could not be imported. See the Odoo log.'));

            return $redirect->setPath('*/*/import', ['_current' => true]);
        }

        if ($result->getErrors()) {
            $this->report($result->getErrors());

            return $redirect->setPath('*/*/import', ['_current' => true]);
        }

        $counts = [$result->getCreated(), $result->getUpdated()];
        if ($checkOnly) {
            $this->messageManager->addSuccessMessage(__('The file is fine: %1 new, %2 changed.', ...$counts));

            return $redirect->setPath('*/*/import', ['_current' => true]);
        }

        $this->messageManager->addSuccessMessage(__('Imported: %1 new, %2 changed.', ...$counts));

        $list = MappingInterface::LIST_ACTIONS[$entity];

        return $redirect->setPath('*/*/' . $list, ['_current' => true, 'entity' => null]);
    }

    /**
     * Get the path of the uploaded file.
     *
     * @return string
     * @throws LocalizedException
     */
    private function getUploadedPath(): string
    {
        $file = $this->getRequest()->getFiles('mapping_file');
        if (empty($file['tmp_name'])) {
            throw new MappingException(__('Choose a CSV file'));
        }

        if (!empty($file['error'])) {
            throw new MappingException(__('Choose a CSV file'));
        }

        if ((int)$file['size'] > self::MAX_BYTES) {
            throw new MappingException(__('The file is too large'));
        }

        return $file['tmp_name'];
    }

    /**
     * Show the first problems. Nothing was saved.
     *
     * @param string[] $errors
     * @return void
     */
    private function report(array $errors): void
    {
        $this->messageManager->addErrorMessage(__('Nothing was imported. Problems found: %1', count($errors)));
        foreach (array_slice($errors, 0, 20) as $error) {
            $this->messageManager->addErrorMessage($error);
        }
    }
}
