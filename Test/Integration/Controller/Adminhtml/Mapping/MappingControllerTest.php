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

namespace MageTips\Odoo\Test\Integration\Controller\Adminhtml\Mapping;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Data\Mapping;
use MageTips\Odoo\Service\Mapping\ResolveMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Test\Integration\Fake\FakeOdooClient;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Integration tests: mapping screens.
 *
 * @since 1.0.0
 */
#[DbIsolation(true)]
class MappingControllerTest extends AbstractBackendController
{
    /** @var string */
    protected $uri = 'backend/magetips_odoo/mapping/order';

    /** @var string */
    protected $resource = 'MageTips_Odoo::mapping';

    protected function setUp(): void
    {
        parent::setUp();
        $odoo = $this->_objectManager->get(FakeOdooClient::class);
        $odoo->reset();
        $odoo->answer('sale.order.fields_get', ['x_note' => ['string' => 'Gift note', 'type' => 'char']]);
        $this->_objectManager->addSharedInstance($odoo, OdooClient::class);
    }

    public function testOrderPageShowsTheGridAndAddButton(): void
    {
        $this->dispatch($this->uri);

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('magetips_odoo_order_mapping_listing', $body);
        $this->assertStringContainsString('Add mapping', $body);
    }

    public function testCustomerPageHasItsOwnGrid(): void
    {
        $this->dispatch('backend/magetips_odoo/mapping/customer');

        $this->assertStringContainsString('magetips_odoo_customer_mapping_listing', $this->getResponse()->getBody());
    }

    public function testGridDataHasLockedAndSavedRows(): void
    {
        $this->save('x_note');

        $items = $this->renderGrid([]);

        $this->assertSame('Customer, found by email', $items['partner_id']['magento_source']);
        $this->assertArrayNotHasKey('actions', $items['partner_id']);
        $this->assertSame('default', $items['x_note']['level']);
        $this->assertSame(['edit', 'delete'], array_keys($items['x_note']['actions']));
    }

    public function testGridCanBeFiltered(): void
    {
        $this->save('x_note');

        $items = $this->renderGrid(['filters' => ['odoo_field' => 'x_n', 'level' => 'default']]);

        $this->assertSame(['x_note'], array_keys($items));
    }

    public function testInheritedRowCanOnlyBeOverridden(): void
    {
        $this->save('x_note');

        $items = $this->renderGrid(['store' => 1]);

        $this->assertSame(['override'], array_keys($items['x_note']['actions']));
    }

    #[DataProvider('newPages')]
    public function testAddressAndLinePagesShowTheirGrid(string $action, string $entity): void
    {
        $this->dispatch('backend/magetips_odoo/mapping/' . $action);

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('magetips_odoo_' . $entity . '_mapping_listing', $body);
        $this->assertStringContainsString('entity/' . $entity, $body);
    }

    public static function newPages(): array
    {
        return [
            ['billingaddress', 'billing_address'],
            ['shippingaddress', 'shipping_address'],
            ['orderline', 'order_line'],
            ['product', 'product'],
        ];
    }

    private function renderGrid(array $params): array
    {
        $this->getRequest()->setParams($params + [
            'namespace' => 'magetips_odoo_order_mapping_listing',
            'isAjax' => true,
        ]);
        $this->getRequest()->getHeaders()->addHeaderLine('Accept', 'application/json');
        $this->dispatch('backend/mui/index/render');

        $data = json_decode($this->getResponse()->getBody(), true);

        return array_column($data['items'], null, 'odoo_field');
    }

    public function testFormOffersBothFieldLists(): void
    {
        $this->dispatch('backend/magetips_odoo/mapping/edit/entity/order');

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('Gift note (x_note, char)', $body);
        $this->assertStringContainsString('order_column:customer_note', $body);
    }

    public function testInheritedMappingIsCopiedForTheStoreView(): void
    {
        $saved = $this->save('x_note');

        $this->dispatch('backend/magetips_odoo/mapping/edit/store/1/id/' . $saved->getEntityId());

        $body = $this->getResponse()->getBody();
        $this->assertStringNotContainsString('name="entity_id" value="' . $saved->getEntityId() . '"', $body);
        $this->assertStringContainsString('value="stores"', $body);
    }

    public function testSaveStoresTheForm(): void
    {
        $this->post($this->form('x_note'));

        $this->assertSessionMessages($this->equalTo(['The mapping was saved.']), MessageInterface::TYPE_SUCCESS);
        $mappings = $this->_objectManager->create(ResolveMappingsService::class)->execute('order', 1);
        $this->assertSame('{"web":"online"}', $mappings[0]->getValueMap());
        $this->assertSame('customer_note', $mappings[0]->getMagentoField());
    }

    public function testLockedFieldIsNotSaved(): void
    {
        $this->post($this->form('partner_id'));

        $this->assertRedirect($this->stringContains('mapping/edit'));
        $this->assertSessionMessages($this->logicalNot($this->isEmpty()), MessageInterface::TYPE_ERROR);
        $this->assertSame([], $this->_objectManager->create(ResolveMappingsService::class)->execute('order', 1));
    }

    public function testDeleteRemovesTheMapping(): void
    {
        $saved = $this->save('x_note');
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);

        $this->dispatch('backend/magetips_odoo/mapping/delete/id/' . $saved->getEntityId());

        $this->assertSessionMessages($this->equalTo(['The mapping was deleted.']), MessageInterface::TYPE_SUCCESS);
    }

    private function post(array $values): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue($values);
        $this->dispatch('backend/magetips_odoo/mapping/save');
    }

    private function form(string $field): array
    {
        return [
            'entity_type' => 'order',
            'scope' => 'default',
            'scope_id' => '0',
            'odoo_field' => $field,
            'source' => 'order_column:customer_note',
            'value_map' => 'web=online',
            'is_active' => '1',
        ];
    }

    private function save(string $field): MappingInterface
    {
        $mapping = new Mapping([
            'entity_type' => 'order',
            'scope' => 'default',
            'scope_id' => 0,
            'direction' => 'export',
            'odoo_model' => 'sale.order',
            'odoo_field' => $field,
            'source_type' => 'static',
            'default_value' => 'x',
        ]);

        return $this->_objectManager->create(MappingRepositoryInterface::class)->save($mapping);
    }
}
