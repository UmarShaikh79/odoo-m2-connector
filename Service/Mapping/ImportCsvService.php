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

namespace MageTips\Odoo\Service\Mapping;

use Magento\Framework\Exception\LocalizedException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Data\Mapping\ImportResult;
use MageTips\Odoo\Data\Mapping\Scope;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Mapper\Mapping\CsvRowMapper;
use MageTips\Odoo\Mapper\Mapping\MappingRequestMapper;
use MageTips\Odoo\Model\ResourceModel\MappingResource;
use MageTips\Odoo\Validator\CsvMappingValidator;

/**
 * Imports a mapping CSV into one level: every line, or none.
 *
 * @since 1.0.0
 */
class ImportCsvService
{
    /** @var \MageTips\Odoo\Mapper\Mapping\CsvRowMapper */
    private $rowMapper;

    /** @var \MageTips\Odoo\Mapper\Mapping\MappingRequestMapper */
    private $requestMapper;

    /** @var \MageTips\Odoo\Validator\CsvMappingValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Mapping\GetLevelMappingsService */
    private $getLevelMappings;

    /** @var \MageTips\Odoo\Service\Mapping\GetOdooFieldsService */
    private $odooFields;

    /** @var \MageTips\Odoo\Service\Mapping\GetMagentoFieldsService */
    private $magentoFields;

    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /** @var \MageTips\Odoo\Model\ResourceModel\MappingResource */
    private $resource;

    /**
     * @param CsvRowMapper $rowMapper
     * @param MappingRequestMapper $requestMapper
     * @param CsvMappingValidator $validator
     * @param GetLevelMappingsService $getLevelMappings
     * @param GetOdooFieldsService $odooFields
     * @param GetMagentoFieldsService $magentoFields
     * @param MappingRepositoryInterface $repository
     * @param MappingResource $resource
     */
    public function __construct(
        CsvRowMapper $rowMapper,
        MappingRequestMapper $requestMapper,
        CsvMappingValidator $validator,
        GetLevelMappingsService $getLevelMappings,
        GetOdooFieldsService $odooFields,
        GetMagentoFieldsService $magentoFields,
        MappingRepositoryInterface $repository,
        MappingResource $resource
    ) {
        $this->rowMapper = $rowMapper;
        $this->requestMapper = $requestMapper;
        $this->validator = $validator;
        $this->getLevelMappings = $getLevelMappings;
        $this->odooFields = $odooFields;
        $this->magentoFields = $magentoFields;
        $this->repository = $repository;
        $this->resource = $resource;
    }

    /**
     * Check the file and, unless only checking, save it.
     *
     * Lines replace the mapping of the same Odoo field. Other mappings stay.
     *
     * @param array[] $lines The file, header first
     * @param string $entityType
     * @param Scope $scope
     * @param bool $checkOnly
     * @return ImportResult
     * @throws LocalizedException The file cannot be read as a whole
     */
    public function execute(array $lines, string $entityType, Scope $scope, bool $checkOnly): ImportResult
    {
        $rows = $this->readRows($lines);
        $existing = $this->getLevelMappings->execute($entityType, $scope);
        $odooFields = $this->getOdooFieldCodes($entityType);
        $sources = $this->getSources($entityType);
        $mappings = [];
        $errors = [];
        $updated = 0;
        foreach ($rows as $number => $row) {
            $values = $this->rowMapper->toForm($row);
            $field = $values['odoo_field'];
            $current = $existing[$field] ?? null;
            $level = [
                'entity_id' => $current ? $current->getEntityId() : 0,
                'entity_type' => $entityType,
                'scope' => $scope->getScope(),
                'scope_id' => $scope->getScopeId(),
            ];
            try {
                $mapping = $this->requestMapper->map($level + $values);
                $this->validator->validate($values, $mapping, $odooFields, $sources);
                $this->assertOnce($mappings, $field);
            } catch (MappingException $e) {
                $errors[] = (string)__('Line %1: %2', $number, $e->getMessage());
                continue;
            }

            $mappings[$field] = $mapping;
            $updated += $current ? 1 : 0;
        }

        // All or nothing: one wrong line and nothing is saved.
        $isAccepted = empty($errors);
        if ($isAccepted) {
            $this->saveUnlessChecking($mappings, $checkOnly);
        }

        $result = new ImportResult();
        $result->setCreated(count($mappings) - $updated);
        $result->setUpdated($updated);
        $result->setErrors($errors);

        return $result;
    }

    /**
     * Name the cells by the header. Empty lines are skipped.
     *
     * @param array[] $lines
     * @return array<int, array<string, string>> Line number to row
     * @throws LocalizedException
     */
    private function readRows(array $lines): array
    {
        $header = array_map('trim', (array)array_shift($lines));
        // Spreadsheets like to put an invisible mark before the first name.
        $header[0] = str_replace("\xEF\xBB\xBF", '', $header[0] ?? '');
        $missing = array_diff(CsvRowMapper::COLUMNS, $header);
        if ($missing) {
            throw new MappingException(__('The file has no column: %1', implode(', ', $missing)));
        }

        $rows = [];
        foreach ($lines as $index => $line) {
            if (implode('', $line) === '') {
                continue;
            }

            if (count($line) !== count($header)) {
                throw new MappingException(__('Line %1 has the wrong number of columns', $index + 2));
            }

            $rows[$index + 2] = array_combine($header, array_map('trim', $line));
        }

        return $rows;
    }

    /**
     * Get the names of the Odoo fields.
     *
     * @param string $entityType
     * @return string[]
     */
    private function getOdooFieldCodes(string $entityType): array
    {
        $codes = [];
        foreach ($this->odooFields->execute($entityType) as $field) {
            $codes[] = $field->getCode();
        }

        return $codes;
    }

    /**
     * Get every Magento source as "type:field".
     *
     * @param string $entityType
     * @return string[]
     */
    private function getSources(string $entityType): array
    {
        $sources = [];
        foreach ($this->magentoFields->execute($entityType) as $field) {
            $sources[] = $field->getSourceType() . ':' . $field->getCode();
        }

        return $sources;
    }

    /**
     * One line per Odoo field.
     *
     * @param array $mappings
     * @param string $field
     * @return void
     * @throws MappingException
     */
    private function assertOnce(array $mappings, string $field): void
    {
        if (!isset($mappings[$field])) {
            return;
        }

        throw new MappingException(__('The field %1 is in the file twice', $field));
    }

    /**
     * Save all of them in one transaction.
     *
     * @param MappingInterface[] $mappings
     * @return void
     * @throws \Exception
     */
    private function save(array $mappings): void
    {
        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($mappings as $mapping) {
                $this->repository->save($mapping);
            }

            $connection->commit();
        } catch (\Exception $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    /**
     * A check run only reports what would happen.
     *
     * @param MappingInterface[] $mappings
     * @param bool $checkOnly
     * @return void
     */
    private function saveUnlessChecking(array $mappings, bool $checkOnly): void
    {
        if ($checkOnly) {
            return;
        }

        $this->save($mappings);
    }
}
