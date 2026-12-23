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

namespace MageTips\Odoo\Test\Unit\Console;

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Serialize\Serializer\Json;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Console\InboundRequeueCommand;
use MageTips\Odoo\Data\InboundLog;
use MageTips\Odoo\Queue\Publisher\InboundPublisher;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Unit tests: InboundRequeueCommand.
 */
class InboundRequeueCommandTest extends TestCase
{
    public function testOneFailureDoesNotStopTheOthers(): void
    {
        $sortOrderBuilder = $this->createStub(SortOrderBuilder::class);
        $sortOrderBuilder->method('setField')->willReturnSelf();
        $sortOrderBuilder->method('setDirection')->willReturnSelf();
        $sortOrderBuilder->method('create')->willReturn($this->createStub(SortOrder::class));
        $criteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addFilter')->willReturnSelf();
        $criteriaBuilder->method('addSortOrder')->willReturnSelf();
        $criteriaBuilder->method('setPageSize')->willReturnSelf();
        $criteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteria::class));

        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([
            new InboundLog(['kind' => 'stock', 'ref' => 'BROKEN', 'payload' => '{broken']),
            new InboundLog(['kind' => 'shipment', 'ref' => 'OUT/1', 'payload' => '{"picking":"OUT/1"}']),
        ]);
        $repository = $this->createStub(InboundLogRepositoryInterface::class);
        $repository->method('getList')->willReturn($results);
        $publisher = $this->createMock(InboundPublisher::class);
        $publisher->expects($this->once())->method('publish')
            ->with(InboundPublisher::TOPIC_SHIPMENT, ['picking' => 'OUT/1']);

        $tester = new CommandTester(new InboundRequeueCommand(
            $repository,
            $criteriaBuilder,
            $sortOrderBuilder,
            $publisher,
            new Json(),
            $this->createStub(LoggerInterface::class)
        ));

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('Republished 1 failed change(s).', $tester->getDisplay());
        $this->assertStringContainsString('1 change(s) could not be republished', $tester->getDisplay());
    }
}
