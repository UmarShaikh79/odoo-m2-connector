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

namespace MageTips\Odoo\Service\Odoo;

/**
 * Reads every page of an Odoo search.
 *
 * One page is not enough when many records share a write_date: the watermark would never move.
 *
 * @since 1.0.0
 */
class ReadAllRecordsService
{
    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(OdooClient $odoo)
    {
        $this->odoo = $odoo;
    }

    /**
     * Read all matching records, oldest change first.
     *
     * @param string $model
     * @param array $query Domain and fields
     * @param int $pageSize
     * @return array[]
     */
    public function execute(string $model, array $query, int $pageSize): array
    {
        $rows = [];
        $offset = 0;
        do {
            $page = $this->odoo->call($model, 'search_read', $query + [
                'order' => 'write_date asc, id asc',
                'limit' => $pageSize,
                'offset' => $offset,
            ]);
            $rows = array_merge($rows, $page);
            $offset += $pageSize;
        } while (count($page) === $pageSize);

        return $rows;
    }
}
