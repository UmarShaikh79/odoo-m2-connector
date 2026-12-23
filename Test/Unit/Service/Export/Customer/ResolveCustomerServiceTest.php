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

namespace MageTips\Odoo\Test\Unit\Service\Export\Customer;

use Magento\Framework\Lock\LockManagerInterface;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Exception\CustomerException;
use MageTips\Odoo\Exception\CustomerLockException;
use MageTips\Odoo\Mapper\Customer\AddressMapper;
use MageTips\Odoo\Mapper\Customer\AddressPayloadMapper;
use MageTips\Odoo\Mapper\Customer\PartnerMatchMapper;
use MageTips\Odoo\Service\Export\Customer\ResolveCustomerService;
use MageTips\Odoo\Service\Mapping\ApplyMappingsService;
use MageTips\Odoo\Service\Odoo\OdooClient;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: ResolveCustomerService.
 */
class ResolveCustomerServiceTest extends TestCase
{
    /**
     * @var array[]
     */
    private array $created = [];

    /**
     * @var array[]
     */
    private array $searches = [];

    /** @var array */
    private array $written = [];

    /** @var ApplyMappingsService|null */
    private ?ApplyMappingsService $mappings = null;

    public function testNewContactsGetTheirMappedValues(): void
    {
        $this->mappings = $this->createStub(ApplyMappingsService::class);
        $this->mappings->method('execute')->willReturnCallback(
            fn (string $entity): array => $entity === 'billing_address' ? ['x_note' => 'bill'] : []
        );

        $this->resolver([])->execute($this->order('new@example.test'));

        $contacts = array_column($this->created, null, 'type');
        $this->assertSame('bill', $contacts['invoice']['x_note']);
        $this->assertArrayNotHasKey('x_note', $this->created[0]);
    }

    private function resolver(
        array $existing,
        ?LockManagerInterface $lockManager = null,
        array $companyContacts = []
    ): ResolveCustomerService {
        $this->created = [];
        $this->mappings ??= $this->createStub(ApplyMappingsService::class);
        $odoo = $this->createStub(OdooClient::class);
        $odoo->method('call')->willReturnCallback(
            function (string $model, string $method, array $payload) use ($existing, $companyContacts): array {
                if ($method === 'create') {
                    $this->created[] = $payload['vals_list'][0];
                    return [100 + count($this->created)];
                }
                if ($method === 'write') {
                    $this->written[] = $payload;
                    return [];
                }
                $this->searches[] = $payload['domain'];
                if ($method === 'search_read') {
                    return $companyContacts;
                }
                return $model === 'res.country' ? [57] : $existing;
            }
        );
        if (!$lockManager) {
            $lockManager = $this->createStub(LockManagerInterface::class);
            $lockManager->method('lock')->willReturn(true);
        }

        $mapper = new AddressMapper();

        return new ResolveCustomerService(
            $odoo,
            $mapper,
            new AddressPayloadMapper(),
            $lockManager,
            new PartnerMatchMapper(),
            $this->mappings
        );
    }

    private function order(string $email): OrderInterface
    {
        $address = $this->createStub(OrderAddressInterface::class);
        $address->method('getFirstname')->willReturn('Test');
        $address->method('getLastname')->willReturn('Buyer');
        $address->method('getStreet')->willReturn(['Main 1', 'Floor 2']);
        $address->method('getCountryId')->willReturn('DE');
        $order = $this->createStub(OrderInterface::class);
        $order->method('getCustomerEmail')->willReturn($email);
        $order->method('getBillingAddress')->willReturn($address);
        return $order;
    }

    public function testNewCustomerGetsAnInvoiceContact(): void
    {
        $values = $this->resolver([])->execute($this->order('a@example.test'))->__toArray();

        $this->assertSame(['partner_id' => 101, 'partner_invoice_id' => 102, 'partner_shipping_id' => 102], $values);
        $this->assertSame('invoice', $this->created[1]['type']);
        $this->assertSame('Floor 2', $this->created[1]['street2']);
        $this->assertSame(57, $this->created[1]['country_id']);
    }

    public function testExistingContactsAreReused(): void
    {
        $values = $this->resolver([7])->execute($this->order('a@example.test'))->__toArray();

        $this->assertSame(['partner_id' => 7, 'partner_invoice_id' => 7, 'partner_shipping_id' => 7], $values);
        $this->assertSame([], $this->created);
    }

    public function testSameEmailSharesOneLockThatIsReleased(): void
    {
        $locks = [];
        $lockManager = $this->createMock(LockManagerInterface::class);
        $lockManager->expects($this->exactly(2))->method('lock')->willReturnCallback(
            function (string $name) use (&$locks): bool {
                $locks[] = $name;
                return true;
            }
        );
        $lockManager->expects($this->exactly(2))->method('unlock');

        $this->resolver([7], $lockManager)->execute($this->order('a@example.test'));
        $this->resolver([7], $lockManager)->execute($this->order('A@Example.test'));

        $this->assertSame($locks[0], $locks[1]);
    }

    public function testBusyCustomerIsRetriedLaterWithoutCreatingAnything(): void
    {
        $lockManager = $this->createStub(LockManagerInterface::class);
        $lockManager->method('lock')->willReturn(false);
        $resolver = $this->resolver([], $lockManager);

        try {
            $resolver->execute($this->order('a@example.test'));
            $this->fail('expected an exception');
        } catch (CustomerLockException $e) {
            $this->assertSame([], $this->created);
        }
    }

    public function testEmailSearchIgnoresCapitalsAndTakesWildcardsLiterally(): void
    {
        $this->resolver([7])->execute($this->order('John_D%e@Example.test'));

        $this->assertSame(['email', '=ilike', 'John\_D\%e@Example.test'], $this->searches[0][0]);
    }

    public function testCompanyContactOrdersOnTheCompanyAccount(): void
    {
        $resolver = $this->resolver([], null, [['id' => 30, 'parent_id' => [20, 'ACME']]]);

        $values = $resolver->execute($this->order('buyer@acme.test'))->__toArray();

        $this->assertSame(30, $values['partner_id']);
        $this->assertSame(20, $this->created[0]['parent_id']);
        $this->assertSame('invoice', $this->created[0]['type']);
        $this->assertCount(1, $this->created);
    }

    public function testMappedValuesAreWrittenToAnExistingCustomer(): void
    {
        $this->mappings = $this->createStub(ApplyMappingsService::class);
        $this->mappings->method('execute')->willReturn(['ref' => 'M-1']);

        $this->resolver([7])->execute($this->order('a@example.test'));

        $this->assertSame([['ids' => [7], 'vals' => ['ref' => 'M-1']]], $this->written);
    }

    public function testEmailIsRequired(): void
    {
        $this->expectException(CustomerException::class);
        $this->resolver([])->execute($this->order(''));
    }
}
