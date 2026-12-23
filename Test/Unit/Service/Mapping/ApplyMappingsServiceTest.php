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

namespace MageTips\Odoo\Test\Unit\Service\Mapping;

use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Mapping;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Mapping\ConvertValueService;
use MageTips\Odoo\Service\Mapping\ReadMagentoValueService;
use MageTips\Odoo\Service\Mapping\ResolveMappingsService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ApplyMappingsService.
 *
 * @since 1.0.0
 */
class ApplyMappingsServiceTest extends TestCase
{
    public function testOnlyMappingsForThisKindOfWriteAreSent(): void
    {
        $service = $this->service([
            $this->mapping('a', 'create'),
            $this->mapping('b', 'update'),
            $this->mapping('c', 'both'),
        ], 'x');

        $this->assertSame(['a' => 'x', 'c' => 'x'], $service->execute('order', $this->order(), true));
        $this->assertSame(['b' => 'x', 'c' => 'x'], $service->execute('order', $this->order(), false));
    }

    public function testEmptyOptionalValueIsNotSent(): void
    {
        $service = $this->service([$this->mapping('a', 'create')], null);

        $this->assertSame([], $service->execute('order', $this->order(), true));
    }

    public function testEmptyRequiredValueStops(): void
    {
        $mapping = $this->mapping('a', 'create');
        $mapping->setIsRequired(true);
        $this->expectException(MappingException::class);

        $this->service([$mapping], null)->execute('order', $this->order(), true);
    }

    private function service(array $mappings, ?string $value): ApplyMappingsService
    {
        $resolver = $this->createStub(ResolveMappingsService::class);
        $resolver->method('execute')->willReturn($mappings);
        $reader = $this->createStub(ReadMagentoValueService::class);
        $reader->method('execute')->willReturn($value);

        return new ApplyMappingsService($resolver, $reader, new ConvertValueService());
    }

    private function mapping(string $field, string $sendOn): Mapping
    {
        return new Mapping(['odoo_field' => $field, 'send_on' => $sendOn]);
    }

    private function order(): OrderInterface
    {
        return $this->createStub(OrderInterface::class);
    }
}
