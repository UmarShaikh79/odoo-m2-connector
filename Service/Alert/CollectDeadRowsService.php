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

namespace MageTips\Odoo\Service\Alert;

use MageTips\Odoo\Data\Alert\Digest;
use MageTips\Odoo\Mapper\Alert\DeadRowMapper;
use MageTips\Odoo\Mapper\Alert\DigestMapper;
use MageTips\Odoo\Model\ResourceModel\DeadRowResource;

/**
 * Collects the exports that died in a period.
 *
 * @since 1.0.0
 */
class CollectDeadRowsService
{
    /** One email lists no more than this; the total still counts every row. */
    private const MAX_ROWS = 50;

    /** @var \MageTips\Odoo\Model\ResourceModel\DeadRowResource */
    private $resource;

    /** @var \MageTips\Odoo\Mapper\Alert\DeadRowMapper */
    private $rowMapper;

    /** @var \MageTips\Odoo\Mapper\Alert\DigestMapper */
    private $digestMapper;

    /**
     * @param DeadRowResource $resource
     * @param DeadRowMapper $rowMapper
     * @param DigestMapper $digestMapper
     */
    public function __construct(
        DeadRowResource $resource,
        DeadRowMapper $rowMapper,
        DigestMapper $digestMapper
    ) {
        $this->resource = $resource;
        $this->rowMapper = $rowMapper;
        $this->digestMapper = $digestMapper;
    }

    /**
     * Collect the rows of the chosen queues.
     *
     * @param string[] $queues
     * @param string $since Included
     * @param string $until Not included
     * @return Digest
     */
    public function execute(array $queues, string $since, string $until): Digest
    {
        $rows = [];
        $total = 0;
        foreach ($queues as $queue) {
            $total += $this->resource->count($queue, $since, $until);
            $found = $this->resource->fetch($queue, $since, $until, self::MAX_ROWS - count($rows));
            foreach ($found as $row) {
                $rows[] = $this->rowMapper->map($queue, $row);
            }
        }

        return $this->digestMapper->map($rows, $total);
    }
}
