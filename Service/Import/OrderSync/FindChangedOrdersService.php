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

namespace MageTips\Odoo\Service\Import\OrderSync;

use MageTips\Odoo\Service\Odoo\ReadAllRecordsService;
use Magento\Framework\FlagManager;
use MageTips\Odoo\Data\OrderSync\ChangedOrders;
use MageTips\Odoo\Mapper\OrderSync\ChangedOrdersMapper;

/**
 * Finds the sale orders that changed, or whose invoices changed, since the last run.
 *
 * @since 1.0.0
 */
class FindChangedOrdersService
{
    public const ORDER_CURSOR = 'magetips_odoo_sync_order_cursor';
    public const INVOICE_CURSOR = 'magetips_odoo_sync_invoice_cursor';
    private const PAGE_SIZE = 200;

    /** Start a little back, for a clock difference between the two servers. */
    private const START_MARGIN_SECONDS = 300;

    /** @var \MageTips\Odoo\Service\Odoo\ReadAllRecordsService */
    private $readAll;

    /** @var \Magento\Framework\FlagManager */
    private $flagManager;

    /** @var \MageTips\Odoo\Mapper\OrderSync\ChangedOrdersMapper */
    private $changedMapper;

    /**
     * @param \MageTips\Odoo\Service\Odoo\ReadAllRecordsService $readAll
     * @param \Magento\Framework\FlagManager $flagManager
     * @param \MageTips\Odoo\Mapper\OrderSync\ChangedOrdersMapper $changedMapper
     */
    public function __construct(
        ReadAllRecordsService $readAll,
        FlagManager $flagManager,
        ChangedOrdersMapper $changedMapper
    ) {
        $this->readAll = $readAll;
        $this->flagManager = $flagManager;
        $this->changedMapper = $changedMapper;
    }

    /**
     * Get the changed sale orders.
     *
     * The first run only sets the starting point: older changes are not reported.
     *
     * @return ChangedOrders
     */
    public function execute(): ChangedOrders
    {
        $orderCursor = (string)$this->flagManager->getFlagData(self::ORDER_CURSOR);
        $invoiceCursor = (string)$this->flagManager->getFlagData(self::INVOICE_CURSOR);
        if ($orderCursor === '' || $invoiceCursor === '') {
            $start = gmdate('Y-m-d H:i:s', time() - self::START_MARGIN_SECONDS);
            $this->flagManager->saveFlag(self::ORDER_CURSOR, $start);
            $this->flagManager->saveFlag(self::INVOICE_CURSOR, $start);
            return $this->changedMapper->map([], $start, $start);
        }

        $orders = $this->read('sale.order', [['write_date', '>=', $orderCursor]]);
        $invoices = $this->read('account.move', [
            ['write_date', '>=', $invoiceCursor],
            ['move_type', 'in', ['out_invoice', 'out_refund']],
        ]);
        $ids = array_column($orders, 'id');
        if ($invoices) {
            $invoiced = $this->read('sale.order', [['invoice_ids', 'in', array_column($invoices, 'id')]]);
            $ids = array_merge($ids, array_column($invoiced, 'id'));
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));

        // Odoo's own times, so a different clock on this server cannot skip a change.
        return $this->changedMapper->map(
            $ids,
            $this->newest($orders, $orderCursor),
            $this->newest($invoices, $invoiceCursor)
        );
    }

    /**
     * Move the starting points. Call after the orders were processed.
     *
     * @param ChangedOrders $changed
     * @return void
     */
    public function commit(ChangedOrders $changed): void
    {
        $this->flagManager->saveFlag(self::ORDER_CURSOR, (string)$changed->getOrderCursor());
        $this->flagManager->saveFlag(self::INVOICE_CURSOR, (string)$changed->getInvoiceCursor());
    }

    /**
     * Forget the starting point.
     *
     * @return void
     */
    public function reset(): void
    {
        if ($this->flagManager->getFlagData(self::ORDER_CURSOR) === null) {
            return;
        }

        $this->flagManager->deleteFlag(self::ORDER_CURSOR);
        $this->flagManager->deleteFlag(self::INVOICE_CURSOR);
    }

    /**
     * Get the latest change time of the records.
     *
     * @param array $records
     * @param string $current Kept when there are none
     * @return string
     */
    private function newest(array $records, string $current): string
    {
        return max([$current, ...array_column($records, 'write_date')]);
    }

    /**
     * Read matching records.
     *
     * @param string $model
     * @param array $domain
     * @return array
     */
    private function read(string $model, array $domain): array
    {
        return $this->readAll->execute($model, ['domain' => $domain, 'fields' => ['write_date']], self::PAGE_SIZE);
    }
}
