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

namespace MageTips\Odoo\Service\Odoo\Transport;

/**
 * One way of talking to Odoo.
 *
 * @since 1.0.0
 */
interface TransportInterface
{
    /**
     * Call a method on an Odoo model.
     *
     * @param string $model
     * @param string $method
     * @param array $payload Named arguments; "ids" selects the records
     * @return mixed
     * @throws \MageTips\Odoo\Exception\TransientException
     * @throws \MageTips\Odoo\Exception\PermanentException
     */
    public function send(string $model, string $method, array $payload): mixed;
}
