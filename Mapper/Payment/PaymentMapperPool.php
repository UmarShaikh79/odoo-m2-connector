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

namespace MageTips\Odoo\Mapper\Payment;

/**
 * The tender line mapper of each payment method. Methods without their own use the default one.
 *
 * @since 1.0.0
 */
class PaymentMapperPool
{
    /** @var \MageTips\Odoo\Mapper\Payment\DefaultPaymentMapper */
    private $defaultMapper;

    /** @var PaymentMapperInterface[] */
    private $paymentMappers;

    /**
     * @param DefaultPaymentMapper $defaultMapper
     * @param PaymentMapperInterface[] $paymentMappers Payment method code to mapper
     */
    public function __construct(
        DefaultPaymentMapper $defaultMapper,
        array $paymentMappers = []
    ) {
        $this->defaultMapper = $defaultMapper;
        $this->paymentMappers = $paymentMappers;
    }

    /**
     * Get the mapper of a payment method.
     *
     * @param string $methodCode
     * @return PaymentMapperInterface
     */
    public function getByMethod(string $methodCode): PaymentMapperInterface
    {
        return $this->paymentMappers[$methodCode] ?? $this->defaultMapper;
    }
}
