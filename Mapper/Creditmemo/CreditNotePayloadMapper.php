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

namespace MageTips\Odoo\Mapper\Creditmemo;

use Magento\Sales\Api\Data\CreditmemoInterface;
use MageTips\Odoo\Data\Odoo\CreditLine;

/**
 * Builds the payload of a draft credit note.
 *
 * @since 1.0.0
 */
class CreditNotePayloadMapper
{
    /**
     * Map the credit note.
     *
     * @param CreditmemoInterface $creditmemo
     * @param CreditLine[] $lines
     * @param array $sale Odoo sale order with "name" and "partner_invoice_id"
     * @param int $currencyId
     * @return array
     */
    public function map(CreditmemoInterface $creditmemo, array $lines, array $sale, int $currencyId): array
    {
        $commands = [];
        foreach ($lines as $line) {
            $values = $line->__toArray();
            // Odoo takes "no product" as false; null cannot be sent.
            $values['product_id'] = $line->getProductId() ?? false;
            $commands[] = [0, 0, $values];
        }

        return [
            'move_type' => 'out_refund',
            'partner_id' => (int)$sale['partner_invoice_id'][0],
            'currency_id' => $currencyId,
            'invoice_date' => substr((string)($creditmemo->getCreatedAt() ?: gmdate('Y-m-d')), 0, 10),
            'ref' => (string)$creditmemo->getIncrementId(),
            'invoice_origin' => (string)$sale['name'],
            'invoice_line_ids' => $commands,
        ];
    }
}
