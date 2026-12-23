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
use Magento\Framework\File\Csv;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageTips\Odoo\Data\Mapping\ImportResult;
use MageTips\Odoo\Mapper\Mapping\CsvRowMapper;
use MageTips\Odoo\Mapper\Mapping\ScopeMapper;
use MageTips\Odoo\Service\Mapping\ExportCsvService;
use MageTips\Odoo\Service\Mapping\GetLevelMappingsService;
use MageTips\Odoo\Service\Mapping\ImportCsvService;
use MageTips\Odoo\Service\Mapping\SampleCsvService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use MageTips\Odoo\Test\Integration\Fake\FakeOdooClient;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Integration tests: CSV export, CSV import and payload preview.
 *
 * @since 1.0.0
 */
#[DbIsolation(true)]
class CsvAndPreviewTest extends AbstractBackendController
{
    /** @var string */
    protected $uri = 'backend/magetips_odoo/mapping/import';

    /** @var string */
    protected $resource = 'MageTips_Odoo::mapping';

    /** @var FakeOdooClient */
    private FakeOdooClient $odoo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->odoo = $this->_objectManager->get(FakeOdooClient::class);
        $this->odoo->reset();
        $this->odoo->answerFrom('order_export');
        $this->odoo->answer('sale.order.fields_get', [
            'x_note' => ['string' => 'Note', 'type' => 'char'],
            'x_web' => ['string' => 'Web', 'type' => 'char'],
        ]);
        $this->_objectManager->addSharedInstance($this->odoo, OdooClient::class);
    }

    public function testExportedFileCanBeImportedAgain(): void
    {
        $this->assertSame(2, $this->import([$this->line('x_note'), $this->line('x_web', '-5')], false)->getCreated());
        $scope = $this->_objectManager->create(ScopeMapper::class)->map($this->getRequest());

        $csv = $this->_objectManager->create(ExportCsvService::class)->execute('order', $scope);

        $this->assertStringContainsString('"\'-5"', $csv);
        $lines = [];
        foreach (explode("\n", trim($csv)) as $line) {
            $lines[] = str_getcsv($line, ',', '"', '');
        }

        $result = $this->_objectManager->create(ImportCsvService::class)->execute($lines, 'order', $scope, false);
        $this->assertSame([0, 2, []], [$result->getCreated(), $result->getUpdated(), $result->getErrors()]);
        $this->assertSame('-5', $this->mappings()['x_web']->getDefaultValue());
    }

    public function testOneBadLineStopsTheWholeImport(): void
    {
        $result = $this->import([$this->line('x_note'), $this->line('x_missing')], false);

        $this->assertStringContainsString('Line 3:', $result->getErrors()[0]);
        $this->assertSame([], $this->mappings());
    }

    public function testCheckOnlySavesNothing(): void
    {
        $this->assertSame(1, $this->import([$this->line('x_note')], true)->getCreated());

        $this->assertSame([], $this->mappings());
    }

    public function testImportWithoutFileIsReported(): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);

        $this->dispatch('backend/magetips_odoo/mapping/importPost/entity/order');

        $this->assertSessionMessages($this->equalTo(['Choose a CSV file']), MessageInterface::TYPE_ERROR);
    }

    public function testUploadedFileIsImported(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'map');
        $header = implode(',', CsvRowMapper::COLUMNS);
        file_put_contents($path, "\xEF\xBB\xBF" . $header . "\n" . implode(',', $this->line('x_note')) . "\n");
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->getFiles()->set('mapping_file', [
            'tmp_name' => $path,
            'error' => 0,
            'size' => filesize($path),
        ]);

        $this->dispatch('backend/magetips_odoo/mapping/importPost/entity/order');

        unlink($path);
        $this->assertSessionMessages($this->equalTo(['Imported: 1 new, 0 changed.']), MessageInterface::TYPE_SUCCESS);
        $this->assertArrayHasKey('x_note', $this->mappings());
    }

    public static function samples(): array
    {
        return [
            'order' => ['order'],
            'customer' => ['customer'],
            'billing address' => ['billing_address'],
            'shipping address' => ['shipping_address'],
            'order line' => ['order_line'],
            'product' => ['product'],
        ];
    }

    #[DataProvider('samples')]
    public function testSampleFilePassesTheImportCheck(string $entity): void
    {
        $this->odoo->answer('sale.order.fields_get', $this->fields(['origin', 'note']));
        $this->odoo->answer('res.partner.fields_get', $this->fields(['vat', 'comment', 'ref', 'email']));
        $this->odoo->answer('product.product.fields_get', $this->fields(['description_sale', 'barcode']));
        $this->odoo->answer('sale.order.line.fields_get', $this->fields(['customer_lead']));
        $csv = $this->_objectManager->create(SampleCsvService::class)->execute($entity);
        $path = tempnam(sys_get_temp_dir(), 'map');
        file_put_contents($path, $csv);
        $lines = $this->_objectManager->create(Csv::class)->getData($path);
        unlink($path);
        $scope = $this->_objectManager->create(ScopeMapper::class)->map($this->getRequest());

        $result = $this->_objectManager->create(ImportCsvService::class)->execute($lines, $entity, $scope, true);

        $this->assertSame([], $result->getErrors());
        $this->assertGreaterThan(0, $result->getCreated());
    }

    public function testImportPageHasTheUploadForm(): void
    {
        $this->dispatch('backend/magetips_odoo/mapping/import/entity/order');

        $this->assertStringContainsString('name="mapping_file"', $this->getResponse()->getBody());
    }

    #[DataFixture('Magento/Sales/_files/order.php')]
    public function testPreviewShowsThePayloadAndWritesNothing(): void
    {
        $this->import([$this->line('x_note', 'hello-preview')], false);
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue(['increment_id' => '100000001']);

        $this->dispatch('backend/magetips_odoo/mapping/preview');

        $body = $this->getResponse()->getBody();
        $this->assertStringContainsString('hello-preview', $body);
        $this->assertStringContainsString('client_order_ref', $body);
        $this->assertSame([], $this->odoo->getCalls('sale.order.create'));
        $this->assertSame([], $this->odoo->getCalls('res.partner.create'));
    }

    private function fields(array $codes): array
    {
        return array_fill_keys($codes, ['type' => 'char']);
    }

    private function import(array $rows, bool $checkOnly): ImportResult
    {
        array_unshift($rows, CsvRowMapper::COLUMNS);
        $scope = $this->_objectManager->create(ScopeMapper::class)->map($this->getRequest());

        return $this->_objectManager->create(ImportCsvService::class)->execute($rows, 'order', $scope, $checkOnly);
    }

    private function line(string $field, string $value = 'x'): array
    {
        return [$field, 'static', '', 'text', '', $value, '0', 'create', '1'];
    }

    private function mappings(): array
    {
        $scope = $this->_objectManager->create(ScopeMapper::class)->map($this->getRequest());

        return $this->_objectManager->create(GetLevelMappingsService::class)->execute('order', $scope);
    }
}
