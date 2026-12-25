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

namespace MageTips\Odoo\Test\Unit\Service\Export\Product\Configurable;

use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable;
use MageTips\Odoo\Service\Export\Product\Configurable\FindParentService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: FindParentService.
 */
class FindParentServiceTest extends TestCase
{
    #[DataProvider('parents')]
    public function testTheOldestParentWins(array $parentIds, int $expected): void
    {
        $resource = $this->createStub(Configurable::class);
        $resource->method('getParentIdsByChild')->willReturn($parentIds);

        $this->assertSame($expected, (new FindParentService($resource))->execute(5));
    }

    public static function parents(): array
    {
        return ['no child' => [[], 0], 'one' => [['8'], 8], 'two' => [['12', '8'], 8]];
    }
}
