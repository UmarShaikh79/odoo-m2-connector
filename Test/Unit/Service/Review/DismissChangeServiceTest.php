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

namespace MageTips\Odoo\Test\Unit\Service\Review;

use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Model\ResourceModel\StatusChangeResource;
use MageTips\Odoo\Service\Review\DismissChangeService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: DismissChangeService.
 */
class DismissChangeServiceTest extends TestCase
{
    public function testChangeThatIsNotHeldIsRefused(): void
    {
        $resource = $this->createStub(StatusChangeResource::class);
        $resource->method('review')->willReturn(false);

        $this->expectException(OrderSyncException::class);

        (new DismissChangeService($resource))->execute(7, 'jane');
    }
}
