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

namespace MageTips\Odoo\Validator;

use Magento\Framework\Validator\EmailAddress;

/**
 * Keeps only usable email addresses.
 *
 * @since 1.0.0
 */
class AlertRecipientValidator
{
    /** @var \Magento\Framework\Validator\EmailAddress */
    private $emailValidator;

    /**
     * @param EmailAddress $emailValidator
     */
    public function __construct(EmailAddress $emailValidator)
    {
        $this->emailValidator = $emailValidator;
    }

    /**
     * Drop everything that is not an email address.
     *
     * @param string[] $recipients
     * @return string[]
     */
    public function filter(array $recipients): array
    {
        $valid = array_filter($recipients, [$this->emailValidator, 'isValid']);

        return array_values($valid);
    }
}
