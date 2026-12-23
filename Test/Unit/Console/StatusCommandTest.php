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
use Magento\Framework\Phrase\Renderer\Placeholder;
use MageTips\Odoo\Api\InboundLogRepositoryInterface;
use MageTips\Odoo\Api\MessageLogRepositoryInterface;
use MageTips\Odoo\Console\StatusCommand;
use MageTips\Odoo\Data\InboundLog;
use MageTips\Odoo\Data\MessageLog;
use MageTips\Odoo\Service\Message\MessageFormatter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Unit tests: StatusCommand.
 */
class StatusCommandTest extends TestCase
{
    public function testEmptyLogsShowAMessageInsteadOfTables(): void
    {
        $output = $this->runCommand([], []);

        $this->assertStringContainsString('No orders in the export log yet.', $output);
        $this->assertStringContainsString('No changes from Odoo yet.', $output);
        $this->assertStringNotContainsString('Attempts', $output);
    }

    public function testLatestOrdersAndChangesAreListed(): void
    {
        $order = new MessageLog(['increment_id' => '000000007', 'status' => 'dead', 'attempts' => 3]);
        $change = new InboundLog(['kind' => 'stock', 'ref' => 'SKU-A', 'status' => 'applied']);

        $output = $this->runCommand([$order], [$change]);

        $this->assertMatchesRegularExpression('/000000007\s*\| dead\s*\| 3\s*\| -/', $output);
        $this->assertMatchesRegularExpression('/stock\s*\| SKU-A\s*\| applied\s*\| -/', $output);
    }

    private function runCommand(array $orders, array $changes): string
    {
        $sortOrderBuilder = $this->createStub(SortOrderBuilder::class);
        $sortOrderBuilder->method('setField')->willReturnSelf();
        $sortOrderBuilder->method('setDirection')->willReturnSelf();
        $sortOrderBuilder->method('create')->willReturn($this->createStub(SortOrder::class));
        $criteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addSortOrder')->willReturnSelf();
        $criteriaBuilder->method('setPageSize')->willReturnSelf();
        $criteriaBuilder->method('create')->willReturn($this->createStub(SearchCriteria::class));

        $orderRepository = $this->createStub(MessageLogRepositoryInterface::class);
        $orderRepository->method('getList')->willReturn($this->results($orders));
        $changeRepository = $this->createStub(InboundLogRepositoryInterface::class);
        $changeRepository->method('getList')->willReturn($this->results($changes));

        $tester = new CommandTester(new StatusCommand(
            $orderRepository,
            $criteriaBuilder,
            $sortOrderBuilder,
            $changeRepository,
            new MessageFormatter(new Placeholder())
        ));
        $tester->execute([]);

        return $tester->getDisplay();
    }

    private function results(array $items): SearchResultsInterface
    {
        $results = $this->createStub(SearchResultsInterface::class);
        $results->method('getItems')->willReturn($items);

        return $results;
    }
}
