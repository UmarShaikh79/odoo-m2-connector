# MageTips_Odoo

Queue-based connector between Magento 2 and Odoo 17, 18, 19 and 20.

| Direction | What | How |
|---|---|---|
| Magento → Odoo | Orders, customers and addresses, cancellations | Order placed → log row → queue → consumer |
| Magento → Odoo | Draft payments, for the payment methods you choose | With the order |
| Magento → Odoo | Credit memos as draft credit notes, refunds, returns, partial cancellations | Credit memo or order saved → queue → consumer |
| Magento → Odoo | Products and prices | Product saved → queue → consumer |
| Magento → Odoo, or back | Stock quantities (you choose the direction) | Cron |
| Odoo → Magento | Shipments | Cron asks Odoo what changed → queue → consumer |

**Status: early version (0.x).** Unit and integration tests, plus runs against Odoo 17, 18, 19 and 20 Community.

## Reliability

- This module never breaks checkout. Note that if RabbitMQ is down, Magento's own inventory module can still fail
  the order, with or without this connector.
- One consumer claims an order at a time, so duplicate messages do not create duplicate Odoo orders.
  Odoo is also searched by order number before creating.
- Temporary errors (network, 401/403, 408, 429, 5xx) are retried with increasing delays; permanent ones are parked as `dead`.
- Orders left `processing` by a crashed consumer are picked up again after 10 minutes.
- A pending order is published again only after 30 minutes without progress, so a busy queue is not filled with
  duplicates.
- Dead orders can be replayed from **Sales → Operations → Odoo Export Log** or with `magetips:odoo:requeue --replay=<order number>`.

With stock direction **Odoo to Magento**, the quantities of shipped products are read from Odoo again after a shipment, so
they are not subtracted twice.

## Requirements

- Magento 2.4 (tested on 2.4.9) with Multi Source Inventory, which is on by default.
- RabbitMQ, configured as the `amqp` queue connection in `app/etc/env.php`.
- Magento cron running.
- Odoo 17, 18, 19 or 20 (tested on Community) with the **Sales** and **Inventory** apps, and **Invoicing** if you
  send payments.

## Install

```bash
composer require magetips/module-odoo
bin/magento module:enable MageTips_Odoo
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode also run:

```bash
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f
```

Without Composer, copy the module to `app/code/MageTips/Odoo` and run the same commands, starting at `module:enable`.

### Queue consumers

Magento cron starts consumers by itself unless `cron_consumers_runner` in `env.php` switches that off. To run them
yourself, keep each one running with Supervisor or a similar tool:

```bash
bin/magento queue:consumers:start magetips.odoo.order.export
bin/magento queue:consumers:start magetips.odoo.adjustment.export
bin/magento queue:consumers:start magetips.odoo.product.export
bin/magento queue:consumers:start magetips.odoo.inbound.stock
bin/magento queue:consumers:start magetips.odoo.inbound.shipment
```

## Prepare Odoo

1. Create a user for the connector. Do not use a person's account.
2. Give that user the rights for what you switch on:

   | Feature | Right in Odoo |
   |---|---|
   | Orders, customers, cancellations | Sales / User |
   | Creating the `Magento <currency>` and price pricelists | Sales / Administrator |
   | Products | Right to create products (on 19: Products / Create) |
   | Payments and credit notes | Invoicing |
   | Stock and shipments | Inventory / User |

3. Signed in as that user, create an API key under **Account Security** in the profile.
4. Create two service products with the internal reference `SHIPPING` and `DISCOUNT`.
5. Check that there is a **tax-excluded** sales tax for every tax percent your shop uses.
6. Switch on every currency your shop sells in.

## Configure

Go to **Stores → Configuration → MageTips → Odoo Connector**.

1. **Odoo version**: the version of your server. It is not detected.
2. **Odoo URI**: for example `https://erp.example.com`, without a trailing slash. Use HTTPS.
3. **Odoo database** and **Odoo API key** (stored encrypted). For Odoo 17 and 18 also **Odoo login**.
4. **Enable order export to Odoo**. Product and stock export need this switch too.
5. Choose what else to use. All of these are off until you set them:

   | Setting | What it does |
   |---|---|
   | Order statuses to export | Empty: every order when it is placed |
   | Payments to create in Odoo | Payment method and Odoo journal code, see [Payments](#payments) |
   | Send credit memos to Odoo | See [Refunds, returns and partial cancellations](#refunds-returns-and-partial-cancellations) |
   | Send products to Odoo | See [Products and prices](#products-and-prices) |
   | Stock direction | See [Stock and shipments](#stock-and-shipments) |
   | Import shipments from Odoo | Works without the order export switch, like stock import |

6. Save, then `bin/magento cache:flush`.

**Order statuses to export**: if you select statuses, for example `processing`, an order is sent the first time it
reaches one of them, either at placement or later (payment, invoice). Editing an order without changing its status does
not send it.

## Check that it works

1. Place a test order.
2. **Sales → Operations → Odoo Export Log** shows it as `success` with the Odoo order ID. `bin/magento
   magetips:odoo:status` gives the same overview in the terminal.
3. If it stays `pending`, the consumer or cron is not running. If it is `retry` or `dead`, the log row and
   `var/log/magetips_odoo.log` say why.

## Odoo versions

Set **Odoo version** to match the server. It is not detected.

| Version | API | Also needed | Order line tax field |
|---|---|---|---|
| 17, 18 | JSON-RPC (`/jsonrpc`) | **Odoo login** of the API key's user | `tax_id` |
| 19, 20 | JSON-2 (`/json/2`) | nothing else | `tax_ids` |

## Prices, tax and totals

Lines are sent without tax: one per product, one for shipping, one negative line per tax rate for discounts.
Every product of an order must exist in Odoo with the same SKU as internal reference, as must the `SHIPPING` and
`DISCOUNT` products (both names are configurable). The Odoo tax is found by its percent; to choose it yourself, fill
**Tax mapping** as `percent:Odoo tax ID`, for example `19:5,7:6`.

After creating the order the totals are compared. A difference above 0.05 is shown as a warning in the export log.

## Customers

The customer is matched by email. Billing and delivery addresses become invoice and delivery contacts below the
customer and are set on the Odoo order; an identical contact is reused. Existing Odoo data is never overwritten.

A person listed under a company in Odoo is matched by email first: the order is placed for that contact, and the
addresses are added under the company.

## Cancellations

A cancelled Magento order cancels the Odoo order. If it was not exported yet, it is never sent. If Odoo has already
delivered it, the row is marked `dead` with that reason, for a person to handle as a return.

## Refunds, returns and partial cancellations

Turn on **Send credit memos to Odoo**. For every new credit memo the connector creates:

- a **draft credit note** with the refunded products, shipping, discounts and adjustments, with the credit memo number
  as reference and the Odoo order as origin. It is not tied to an invoice: Finance matches and posts it;
- a **draft outgoing payment**, if the order's payment method is listed under **Payments to create in Odoo**;
- a **return receipt** for items returned with "Return to Stock", up to what Odoo has delivered. The warehouse
  validates it. None is created with stock direction **Magento to Odoo**, because Magento already sends the new
  quantity and the items would be counted twice.

When part of an order is cancelled, the quantities and discounts of the Odoo order are lowered and the draft payment
is corrected. This needs no setting. It stops if Odoo has already delivered more than is left.

Both wait for the order to be in Odoo. Failed entries are under **Sales → Operations → Odoo Refund Log**, where they
can be replayed. Magento Open Source has no return requests (RMA), so a return starts from the credit memo. "Return to
Stock" is read when the credit memo is made in the admin; refunds through the web API create no return receipt.

Items refunded before they were shipped are taken off the Odoo sales order, so the warehouse does not send them. This works with **Send credit memos to Odoo** off as well. As in Magento, a refund counts against shipped items first. If Odoo had not invoiced the order yet, its later invoice already leaves these items out, so delete the draft credit note.

Cancelled orders, and orders closed by a full refund, are never created in Odoo as new sales, also not by a retry or a replay.

## Order history

Each export, failure, cancellation and credit memo adds a note to the order's history. Customers don't see these notes
and get no email.

## Products and prices

Turn on **Send products to Odoo**. Every saved simple or virtual product is queued and written to the Odoo product
with the same SKU, which is created if it is missing. Configurable, bundle and grouped parents are not sent.

```
bin/magento magetips:odoo:product:export --all
bin/magento queue:consumers:start magetips.odoo.product.export
```

- Magento wins: name, weight, sales price and mapped fields in Odoo are overwritten. The product type is set only when
  the product is created. If the SKU belongs to a variant in Odoo, the shared name changes for all variants.
- Prices are sent without tax. Each website gets the pricelist `Magento prices <website>` with the base price, special
  price and tier prices for all customers, and `Magento prices <website> - <group>` for group prices. A group pricelist
  holds only that group's own prices. Rules in your other pricelists are never touched.
- Odoo's sales price is in the company currency. It is only written if that is the shop's base currency.
- The Odoo user needs the right to create products and to edit pricelists.
- A save of one product is picked up. Mass price updates and imports are not: run the command afterwards.
- A product that could not be exported is in `var/log/magetips_odoo.log`; saving it again retries.

## Stock and shipments

**Stock direction** decides who owns the quantities:

- **Odoo to Magento**: Odoo's quantity is written to the configured Magento source.
- **Magento to Odoo**: the quantity of that source is set as the on-hand quantity of one Odoo location. A cron sends
  the SKUs that changed since they were last sent. `bin/magento magetips:odoo:stock:export --all` sends everything.

**Import shipments from Odoo** is a separate switch.

With Magento to Odoo:

- Only simple products are sent, and the SKU must exist in Odoo as a storable product. Export products first.
- A correction made in Odoo stays until the Magento quantity changes, or until you run the command with `--all`.
- A SKU that could not be written is logged and tried again after an hour.
- Products tracked by lot or serial number are not supported.
- If you ship in Magento, also handle the delivery in Odoo, otherwise it stays open there.
- The Odoo user needs inventory rights.

## Currency

Each sale order is sent with a pricelist in the order's own currency, named `Magento EUR` and so on. It has no price
rules, so Odoo does not change any price. The connector creates it the first time.

- The currency must be active in Odoo. Otherwise the order is not exported and the log says which currency is missing.
- Creating a pricelist needs Sales Administrator rights. Without them, create it in Odoo by hand with that name.

## Payments

Add payment methods and the code of an Odoo bank or cash journal under **Payments to create in Odoo**. Each exported
order paid with such a method also gets a **draft** customer payment for the order total, with the order number as
memo. Finance checks and posts it.

- Nothing is checked against the gateway. Choose the order statuses so that only paid orders are exported.
- Cancelling the order cancels the draft. A payment that is already posted is left alone and reported in the log.
- The Odoo user of the API key needs accounting rights.
- For details of one gateway, implement `Mapper\Payment\PaymentMapperInterface` and add it to `paymentMappers` of
  `PaymentMapperPool` in `di.xml`.

## Field mapping

Sales > Operations has a mapping page each for orders, customers, billing addresses, shipping addresses, order lines
and products. They add Magento values to the `sale.order`, `res.partner`, `sale.order.line` and `product.product`
records the connector writes. Product mappings work on the default level only.

- Address mappings are written when a contact is created. A contact that is reused is not changed.
- Order line mappings apply to product lines, not to shipping or discount lines. Product attributes come from the
  ordered variant, and dropdown attributes are sent as their label.

Levels are default, website and store view; the more specific one wins and can switch a field off.
Fields the connector fills itself are locked. An exported order is never updated. A customer mapping set to update
existing customers overwrites the values in Odoo.

Each grid can export the mappings saved at the open level as CSV and import a file into it, all lines or none, with a
check-only mode. The payload preview shows what an export of an order would send without writing to Odoo. It shows
customer data, so it has its own permission.

## Stored payloads

*Sales > Operations > Odoo Payloads* shows what was sent to Odoo (orders, cancellations, payments, products,
prices, stock) and what came back (stock, shipments), with personal data masked. Payloads older than 30 days are deleted every night
(`Stores > Configuration > MageTips > Odoo Connector > Stored payloads`), or at once with
`bin/magento magetips:odoo:cleanup`. Order and import log entries are kept: the connector needs them
to recognise orders and changes it already handled.

## Tests

The paths below are for a copy in `app/code`. After a Composer install, use `vendor/magetips/module-odoo` instead.

Unit tests, from the Magento root:

```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/MageTips/Odoo/Test/Unit
```

Integration tests install Magento into their own database. Copy
`dev/tests/integration/etc/install-config-mysql.php.dist` to `install-config-mysql.php`, point it at an empty
database (never the shop's one: it is wiped) and a separate RabbitMQ vhost, then:

```bash
cd dev/tests/integration
php ../../../vendor/bin/phpunit -c phpunit.xml.dist ../../../app/code/MageTips/Odoo/Test/Integration
```

Odoo is replaced by a fake in these tests, so no Odoo server is needed.

## Code layout

| Folder | What is in it |
|---|---|
| `Service/` | Business logic: export and cancel, stock and shipment import, Odoo client |
| `Queue/` | Publishers, and thin consumers that receive their service as a proxy |
| `Mapper/`, `Data/` | Objects in, objects out: Magento records to Odoo payloads and queue messages |
| `Validator/` | Checks before an order is queued and before a message is used |
| `Exception/` | One exception per domain; each is either permanent or temporary |
| `Observer/`, `Cron/`, `Console/`, `Controller/`, `Ui/` | Entry points |
| `Api/`, `Data/`, `Repository/` | Interfaces, data objects and repositories of the stored records |
| `Model/` | Models, resource models and collections only |
| `System/`, `Logger/` | Configuration and logging |

## Commands

`magetips:odoo:status`, `magetips:odoo:mapping:fields <entity>` (order, customer, billing_address, shipping_address, order_line, product), `magetips:odoo:cleanup`, `magetips:odoo:requeue`, `magetips:odoo:inbound:poll`, `magetips:odoo:inbound:requeue`, `magetips:odoo:product:export`, `magetips:odoo:stock:export`

## Logging

The connector writes to its own file, `var/log/magetips_odoo.log`: errors (orders marked dead, failed stock or
shipment changes), warnings (retries, totals that differ) and successful exports. Log lines are always in English.

### Debug log

Switch on **Debug logging** in the settings to write every Odoo call (request, response, status, duration) to
`var/log/magetips_odoo_debug.log`. Text values are masked unless the field is known to hold no personal data;
IDs, quantities, prices, SKUs and order numbers stay readable. The API key is never written. Odoo's error messages
are kept with email addresses removed, so they can still contain a name. Switch it off after use: the file is not
rotated by the module.

## Languages

English and German (`i18n/`). Messages in the export and inbound logs are stored as English text plus values and
translated when they are shown, so an admin with a German account reads them in German. Rows written before this
change stay in English.

## Not supported yet

- Currency conversion, gift cards, store credit, reward points and combined tax rates (totals are flagged as different).
- Odoo fiscal positions; bundle products with dynamic price are untested.
- Updating existing Odoo customers (matched by email); VAT numbers.
- Return requests (RMA), exchanges, and linking a credit note to its Odoo invoice.
- Waiting for payment before export.
- Several warehouses: stock syncs one Magento source with Odoo's total (import) or one Odoo location (export).
- Configurable, bundle and grouped parents, Odoo variants, product images and categories.
- A list in the admin for products that failed to export.
- A shipment that is replayed after a crash can ship a partly delivered order twice.
- Very large backlogs: the poller reads all changes into memory, including on the first run.

## Licence

Open Software License (OSL 3.0). See LICENSE.
