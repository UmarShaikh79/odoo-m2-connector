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

namespace MageTips\Odoo\Service\Import\Shipment;

use MageTips\Odoo\Service\Odoo\OdooClient;

/**
 * Finds the tracking fields of Odoo deliveries. They only exist when Odoo's delivery app is installed.
 *
 * @since 1.0.0
 */
class GetTrackingFieldsService
{
    private const FIELDS = ['carrier_tracking_ref', 'carrier_id'];

    /** @var \MageTips\Odoo\Service\Odoo\OdooClient */
    private $odoo;

    /**
     * @param OdooClient $odoo
     */
    public function __construct(
        OdooClient $odoo
    ) {
        $this->odoo = $odoo;
    }

    /**
     * Get the fields that can be read.
     *
     * @return string[]
     */
    public function execute(): array
    {
        $definitions = $this->odoo->call('stock.picking', 'fields_get', [
            'allfields' => self::FIELDS,
            'attributes' => ['type'],
        ]);

        return array_values(array_intersect(self::FIELDS, array_keys((array)$definitions)));
    }
}
