# Changelog

This project follows [Semantic Versioning](https://semver.org). Before 1.0.0, a minor release may change behaviour.

## 0.10.2 - 2026-12-25

Documentation only; the code is the same as 0.10.1.

### Changed

- The README explains products, variants, configurable products, categories and how to update.

## 0.10.1 - 2026-12-25

### Fixed

- A saved Odoo product ID is only used if that product still fits, so a replaced Odoo database is not written to
  wrongly.
- Changed options of a child are reported instead of being ignored, and renamed options are renamed in Odoo.
- Attributes with the same label no longer drop every variant.
- Several product consumers running at once no longer create categories, attributes, price lists or products twice.
  Configurable products are exported one at a time.
- A product with one variant is no longer renamed after it while configurable products are switched off. Because of
  this, any product with an attribute value in Odoo now counts as a variant: its name and price are not written.

## 0.10.0 - 2026-12-25

### Added

- New products can get their Magento category in Odoo. Off by default.

## 0.9.0 - 2026-12-25

Run `setup:upgrade` after updating: the product queue table gets a column.

### Added

- Configurable products can be sent as one Odoo product with variants. Off by default.

## 0.8.1 - 2026-12-25

### Fixed

- Exporting a SKU that is a variant in Odoo no longer renames and reprices all variants of that product. Only the
  variant's own fields are written.

## 0.8.0 - 2026-12-24

Run `setup:upgrade` after updating: the status change table gets two columns.

### Added

- Held order changes can be checked again, approved or dismissed, with a new permission, "Review Odoo changes".

## 0.7.0 - 2026-12-24

Run `setup:upgrade` after updating: the status change table gets new columns. There is a new consumer,
`magetips.odoo.order.status`.

### Added

- Rules can write a status and a comment to the order when it changes in Odoo, with an optional customer email.
  Off by default.

## 0.6.0 - 2026-12-24

Run `setup:upgrade` after updating: there is a new table and a new index.

### Added

- Report of order changes made in Odoo: confirmed, delivered, invoiced, paid, credit note, cancelled, changed total.
  Off by default, and no Magento order is changed.

### Fixed

- Alert emails showed the stored form of an error message instead of the readable text.

## 0.5.0 - 2026-12-24

### Added

- Email alerts for exports that are marked `dead`. Off by default.

## 0.4.0 - 2026-12-24

### Added

- Optional confirmation of Odoo orders, per payment method. Off by default.

## 0.3.0 - 2026-12-24

Run `setup:upgrade` after updating: the import log gets a new column.

### Added

- Carrier and tracking numbers of Odoo deliveries are added to Magento shipments, also when they are entered after
  the delivery was validated.

### Fixed

- A partial delivery that was changed in Odoo after its import is no longer shipped a second time.

## 0.2.2 - 2026-12-24

### Documentation

- The README draws the flow as a diagram with steps that open on click.

## 0.2.1 - 2026-12-24

### Fixed

- The customer mapping page no longer lists two address fields as built-in rows.

### Documentation

- Shorter README with screenshots and how to add payment methods.

## 0.2.0 - 2026-12-24

To upgrade, run `bin/magento setup:upgrade` and start the new consumer, `magetips.odoo.adjustment.export`.

### Added

- Credit memos as draft credit notes, with a draft outgoing payment and a return receipt for restocked items.
- Partial cancellations lower the Odoo order and its draft payment.
- Items refunded before shipping are taken off the Odoo sales order.
- Notes in the Magento order history about what was sent to Odoo.
- Odoo Refund Log in the admin, with replay.

### Fixed

- Cancelled and closed orders are no longer sent to Odoo by a retry, a replay or a late status change.

## 0.1.0 - 2026-12-23

First public release, for Magento 2.4 and Odoo 17 to 20.

- Orders, customers, addresses and cancellations to Odoo, in the order's currency.
- Draft customer payments for chosen payment methods.
- Products and prices, including special, tier and customer group prices.
- Stock in either direction, and shipments from Odoo.
- Field mapping in the admin, with CSV import and export and a payload preview.
- Queues with retries, export log, stored payloads, debug log and console commands.
- English and German.
