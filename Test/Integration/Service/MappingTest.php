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

namespace MageTips\Odoo\Test\Integration\Service;

use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Data\Mapping;
use MageTips\Odoo\Service\Mapping\ResolveMappingsService;
use MageTips\Odoo\Test\Integration\AbstractOdooTestCase;

/**
 * Integration tests: field mapping storage and store levels.
 */
class MappingTest extends AbstractOdooTestCase
{
    public function testSavedMappingCanBeReadAndDeleted(): void
    {
        $saved = $this->repository()->save($this->mapping('x_note'));
        $read = $this->repository()->getById($saved->getEntityId());

        $this->assertSame('x_note', $read->getOdooField());
        $this->assertTrue($read->getIsActive());
        $this->assertTrue($this->repository()->delete($read));
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById($saved->getEntityId());
    }

    public function testOneMappingPerFieldAndLevel(): void
    {
        $this->repository()->save($this->mapping('x_note'));
        $this->expectException(CouldNotSaveException::class);

        $this->repository()->save($this->mapping('x_note'));
    }

    public function testStoreViewWinsOverWebsiteAndDefault(): void
    {
        $this->repository()->save($this->mapping('x_note', 'default', 0, 'from_default'));
        $this->repository()->save($this->mapping('x_note', 'websites', 1, 'from_website'));
        $this->repository()->save($this->mapping('x_note', 'stores', 1, 'from_store'));
        $this->repository()->save($this->mapping('x_channel', 'default', 0, 'web'));
        $this->repository()->save($this->mapping('x_off', 'default', 0, 'on'));
        $off = $this->mapping('x_off', 'stores', 1, 'on');
        $off->setIsActive(false);
        $this->repository()->save($off);

        $resolved = [];
        $resolver = $this->objectManager->create(ResolveMappingsService::class);
        foreach ($resolver->execute(MappingInterface::ORDER, 1) as $mapping) {
            $resolved[$mapping->getOdooField()] = $mapping->getDefaultValue();
        }

        $this->assertSame(['x_note' => 'from_store', 'x_channel' => 'web'], $resolved);
    }

    private function repository(): MappingRepositoryInterface
    {
        return $this->objectManager->get(MappingRepositoryInterface::class);
    }

    private function mapping(
        string $field,
        string $scope = 'default',
        int $scopeId = 0,
        string $value = 'x'
    ): MappingInterface {
        return new Mapping([
            'entity_type' => 'order',
            'scope' => $scope,
            'scope_id' => $scopeId,
            'direction' => 'export',
            'odoo_model' => 'sale.order',
            'odoo_field' => $field,
            'source_type' => 'static',
            'default_value' => $value,
        ]);
    }
}
