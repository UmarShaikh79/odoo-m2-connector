# Changelog

This project follows [Semantic Versioning](https://semver.org). Before 1.0.0, a minor release may change behaviour.

## Unreleased

### Added

- Items refunded before shipping are taken off the Odoo sales order
- Cancelled and closed orders are no longer sent to Odoo by a retry, a replay or a late status change
- Credit memos as draft credit notes, with a draft outgoing payment and a return receipt for restocked items.
- Partial cancellations lower the Odoo order and its draft payment.
- Notes in the Magento order history about what was sent to Odoo.
- Odoo Refund Log in the admin, with replay.

## 0.1.0 - 2026-12-23

First public release, for Magento 2.4 and Odoo 17 to 20.

- Orders, customers, addresses and cancellations to Odoo, in the order's currency.
- Draft customer payments for chosen payment methods.
- Products and prices, including special, tier and customer group prices.
- Stock in either direction, and shipments from Odoo.
- Field mapping in the admin, with CSV import and export and a payload preview.
- Queues with retries, export log, stored payloads, debug log and console commands.
- English and German.
