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

use MageTips\Odoo\Data\Mapping\Scope;
use MageTips\Odoo\Mapper\Mapping\CsvContentMapper;
use MageTips\Odoo\Mapper\Mapping\CsvRowMapper;

/**
 * Writes the mappings of one level as CSV.
 *
 * @since 1.0.0
 */
class ExportCsvService
{
    /** @var \MageTips\Odoo\Service\Mapping\GetLevelMappingsService */
    private $getLevelMappings;

    /** @var \MageTips\Odoo\Mapper\Mapping\CsvRowMapper */
    private $rowMapper;

    /** @var \MageTips\Odoo\Mapper\Mapping\CsvContentMapper */
    private $contentMapper;

    /**
     * @param GetLevelMappingsService $getLevelMappings
     * @param CsvRowMapper $rowMapper
     * @param CsvContentMapper $contentMapper
     */
    public function __construct(
        GetLevelMappingsService $getLevelMappings,
        CsvRowMapper $rowMapper,
        CsvContentMapper $contentMapper
    ) {
        $this->getLevelMappings = $getLevelMappings;
        $this->rowMapper = $rowMapper;
        $this->contentMapper = $contentMapper;
    }

    /**
     * Get the file content. Without mappings it is an empty template.
     *
     * @param string $entityType
     * @param Scope $scope
     * @return string
     */
    public function execute(string $entityType, Scope $scope): string
    {
        $lines = [];
        foreach ($this->getLevelMappings->execute($entityType, $scope) as $mapping) {
            $lines[] = $this->rowMapper->toCsv($mapping);
        }

        return $this->contentMapper->map($lines);
    }
}
