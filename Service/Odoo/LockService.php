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

use Magento\Framework\Lock\LockManagerInterface;
use MageTips\Odoo\Exception\TransientException;

/**
 * Lets one consumer at a time run a step, so that two of them do not create the same record in Odoo.
 *
 * Locks are never nested: older Magento versions allow one database lock per connection.
 *
 * @since 1.0.0
 */
class LockService
{
    /** For categories, attributes, price lists and configurable products, which products share. */
    public const SHARED = 'shared_records';

    private const PREFIX = 'magetips_odoo_';
    private const WAIT_SECONDS = 300;

    /** @var LockManagerInterface */
    private $lockManager;

    /** @var bool */
    private $isHeld = false;

    /**
     * @param LockManagerInterface $lockManager
     */
    public function __construct(
        LockManagerInterface $lockManager
    ) {
        $this->lockManager = $lockManager;
    }

    /**
     * Run the step while holding the lock. A step started under a lock runs under that one.
     *
     * @param string $name
     * @param callable $step
     * @return mixed What the step returns
     * @throws TransientException
     */
    public function execute(string $name, callable $step): mixed
    {
        if ($this->isHeld) {
            return $step();
        }

        if (!$this->lockManager->lock(self::PREFIX . $name, self::WAIT_SECONDS)) {
            throw new TransientException(__('Another consumer is still writing to Odoo'));
        }

        $this->isHeld = true;
        try {
            return $step();
        } finally {
            $this->isHeld = false;
            $this->lockManager->unlock(self::PREFIX . $name);
        }
    }
}
