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

namespace MageTips\Odoo\Test\Unit\Service\Message;

use Magento\Framework\Phrase\Renderer\Placeholder;
use MageTips\Odoo\Exception\TransientException;
use MageTips\Odoo\Service\Message\MessageFormatter;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: MessageFormatter.
 */
class MessageTest extends TestCase
{
    public function testNestedMessageSurvivesStorage(): void
    {
        $message = new MessageFormatter(new Placeholder());
        $error = new TransientException(__('Odoo HTTP %1', 503));
        $stored = $message->encode(__('Gave up after retries: %1', $error));

        $this->assertStringContainsString('Gave up after retries: %1', $stored);
        $this->assertSame('Gave up after retries: Odoo HTTP 503', $message->render($stored));
    }

    public function testOldPlainTextIsShownUnchanged(): void
    {
        $message = new MessageFormatter(new Placeholder());

        $this->assertSame('Unknown SKU', $message->render('Unknown SKU'));
        $this->assertSame('', $message->render(null));
    }
}
