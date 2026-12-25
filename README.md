# Magento 2 – Odoo Connector

Sends orders from Magento 2 to Odoo 17–20 and keeps stock and shipments in step. Everything runs through queues, so
Odoo never slows down checkout.

Early version (0.x), tested with Magento 2.4.9 and Odoo 17–20 Community.

## What it does

| Magento | | Odoo |
|---|:---:|---|
| Order, customer, addresses | → | Quotation (or confirmed order) and contacts |
| Payment (methods you choose) | → | Draft payment |
| Cancellation, partial cancellation | → | Order cancelled or lowered |
| Credit memo | → | Draft credit note, refund payment, return receipt |
| Products and prices | → | Products and pricelists |
| Configurable product (optional) | → | One product with variants |
| Category (optional) | → | Product category |
| Stock | ⇄ | On-hand quantity (you pick the direction) |
| Shipment with tracking number | ← | Validated delivery |

## How it works

```mermaid
flowchart TD
    A([Order, credit memo or product saved]) --> B[RabbitMQ queue]
    B --> C[Consumer]
    C --> D{Odoo accepts it?}
    D -- Yes --> E([Success: logged, note on the order])
    D -- Temporary error --> F[Retry later]
    F --> B
    D -- Permanent error or no retries left --> G([Dead])
    G -- Fix the cause, then Replay --> B

    H([Cron asks Odoo for changes]) --> I[RabbitMQ queue]
    I --> J([Consumer updates Magento stock and shipments])
```

Click a step for details:

<details>
<summary><b>1. Something is saved in Magento</b></summary>

The connector writes a queue row and publishes a message. Checkout never waits for Odoo.
</details>

<details>
<summary><b>2. A consumer sends it</b></summary>

Only one consumer can claim a row. Odoo is searched first, so nothing is created twice.
</details>

<details>
<summary><b>3. It works</b></summary>

The log shows `success` with the Odoo ID. Orders also get a history note, which customers don't see.
</details>

<details>
<summary><b>4. It fails</b></summary>

- **Temporary** (network, timeout, server error, rejected key): retried after 1, 5, 15 and 60 minutes by default.
- **Permanent** (for example an unknown SKU): marked `dead` with the reason. Fix it, then press **Replay** in the
  export or refund log. A product is sent again when you save it.
</details>

<details>
<summary><b>5. Changes coming from Odoo</b></summary>

With stock or shipment import on, cron asks Odoo what changed and queues each change.
</details>

## Important records

| Record | Matched in Odoo by |
|---|---|
| Order (`sale.order`) | Magento order number, in *Customer Reference* |
| Customer (`res.partner`) | Email; addresses become contacts below it |
| Product | SKU = *Internal Reference* |
| Configurable product | One product template; each child is a variant, matched by SKU |
| Category | Name and parent, under a top category `Magento` |
| Shipping and discount lines | Service products `SHIPPING` and `DISCOUNT` |
| Tax | Same percent, tax-excluded (or your tax mapping) |
| Currency | Pricelist `Magento <currency>`, created for you |
| Payment | Journal code you set per payment method |

Existing Odoo customers are not overwritten, and nothing is created twice.

## Install

Needs Magento 2.4 with RabbitMQ and cron, and Odoo with **Sales** and **Inventory** (plus **Invoicing** for payments
and credit notes).

```bash
composer require magetips/module-odoo
bin/magento module:enable MageTips_Odoo
bin/magento setup:upgrade
```

In production mode also run `setup:di:compile` and `setup:static-content:deploy`.

To update, run `composer update magetips/module-odoo`, then `bin/magento setup:upgrade`, and restart your consumers.

Magento cron starts the consumers. To run them yourself (for example with Supervisor):

```bash
bin/magento queue:consumers:start magetips.odoo.order.export
bin/magento queue:consumers:start magetips.odoo.adjustment.export
bin/magento queue:consumers:start magetips.odoo.product.export
bin/magento queue:consumers:start magetips.odoo.inbound.stock
bin/magento queue:consumers:start magetips.odoo.inbound.shipment
bin/magento queue:consumers:start magetips.odoo.order.status
```

## Walkthrough

### 1. Prepare Odoo

1. Create a separate user for the connector and, signed in as that user, an API key (**Account Security**).
2. Give it rights for what you use: **Sales** (Administrator, to create pricelists), **Invoicing** for payments,
   **Inventory** for stock and shipments, and product creation for product export (with attributes and product
   categories, if you send configurable products or categories).
3. Create the service products `SHIPPING` and `DISCOUNT`.
4. Switch on your shop's currencies and check that a tax-excluded sales tax exists for each tax percent.

### 2. Connect

**Stores → Configuration → MageTips → Odoo Connector**

![Connection settings](docs/images/settings-connection.webp)

### 3. Choose what to sync

![Sync, payment and log settings](docs/images/settings-options.webp)

### 4. Test

Place an order. **Sales → Operations → Odoo Export Log** should show `success` with the Odoo ID.

| Status | Meaning |
|---|---|
| `pending` for long | Cron or the consumer is not running |
| `retry` | Temporary problem, it will try again |
| `dead` | Fix the cause shown in the row, then **Replay** |

## Settings

| Setting | Notes |
|---|---|
| Enable order export to Odoo | Main switch; product and stock export need it too |
| Order statuses to export | Empty: every order when placed. Otherwise the first time it reaches one |
| Odoo version, URI, database, API key | Version is not detected. Use HTTPS. 17 and 18 also need **Odoo login** |
| Stock direction | Off, Odoo → Magento, or Magento → Odoo |
| Magento inventory source / Odoo stock location | What is synced. The location is for Magento → Odoo |
| Import shipments from Odoo | Validated deliveries become Magento shipments; tracking numbers need the Odoo **Delivery** app |
| SKU for shipping / discount lines | Service products in Odoo |
| Tax mapping | Optional, `percent:Odoo tax ID`, for example `19:5,7:6` |
| Confirm orders in Odoo for | Payment methods whose orders are confirmed. Empty: all stay quotations. Not confirmed if the totals differ |
| Payments to create in Odoo | See [Payment methods](#payment-methods) |
| Send products to Odoo | First load: `magetips:odoo:product:export --all` |
| Send configurable products | One Odoo product with variants; needs the setting above |
| Send product categories | New products get their category, under "Magento" in Odoo |
| Send credit memos to Odoo | Draft credit note, refund payment and return receipt |
| Retry delays | Seconds, one per retry |
| Debug logging | Every API call, personal data masked. Switch off after use |
| Stored payloads | Keep sent and received data for some days (default 30) |
| Email alerts | Off by default. See [Email alerts](#email-alerts) |
| Order changes in Odoo | Off by default. See [Order changes in Odoo](#order-changes-in-odoo) |

## Email alerts

Switch on **Send email alerts** and enter the addresses. Cron then emails a summary of the exports that were marked
`dead` (orders, products, credit memos or cancellations) and of changes from Odoo held for review. You choose which of these, and the minutes between two
emails (default 60). Only failures after switching on are reported. Failed imports from Odoo are not included.

## Order changes in Odoo

Switch on **Report order changes from Odoo**. Cron then lists what changed on exported orders under **Sales >
Operations > Odoo Status Changes**: confirmed, delivered, invoiced, paid, credit note, cancelled or a changed total.
Each row says what it means for Magento: would apply, nothing to do, or held for review with the reason. Only changes
after switching on are listed.

Add rules to decide per situation:

| Action | What happens |
|---|---|
| Report only (default) | Listed, the order is not changed |
| Ignore | Not listed |
| Update order | A status and/or a comment are written to the order, optionally with an email to the customer |

- The connector never cancels, ships, invoices or refunds from these rules.
- A status is only set if it belongs to the order's **current state**, otherwise the change is held. Changing the
  state is not done: for "paid" on a new order, assign your status to the state `new`.
- If several things are true at once, only the latest stage sets the status.
- Each change is written once, so a status changed by hand afterwards is kept.
- Orders on hold or closed are not updated.
- Run the consumer `magetips.odoo.order.status`.

**Held changes** have actions in the same list (permission **Review Odoo changes**):

| Action | What it does |
|---|---|
| Check again | Reads the order from Odoo and applies the current rules, for example after you fixed the cause in Magento |
| Approve | Only for "Update order" rules: adds the comment with your name, and the status if it fits the order state. No email |
| Dismiss | Closes the change without touching the order |

Approving never invoices, ships, cancels or refunds. A dismissed change stays dismissed; only "Order total changed" is
listed again if the total matches and then differs once more.

## Products

Switch on **Send products to Odoo**, then run `magetips:odoo:product:export --all` once, and again after mass updates
or imports. Simple and virtual products are sent on every save, with their prices. Magento overwrites name, weight and
price.

### Variants

For a SKU that is a variant in Odoo, only weight and mapped variant fields (barcode, volume, cost) are written, so the
other variants are not renamed or repriced. This also holds for a single product you gave an attribute in Odoo.

### Configurable products

Switch on **Send configurable products** (off by default).

| In Magento | In Odoo |
|---|---|
| Configurable product | One product; only the variants Magento has are created |
| Child | Variant; saving it exports its parent |
| Lowest child price | Sales price; each child's own price is in the pricelists |
| Child removed | Nothing is deleted |
| Option renamed | The value is renamed, if no other Odoo product uses it |
| Child gets another option | Reported as failed, the variant keeps its values |
| Configurable attribute added or removed | Reported as failed; change it in Odoo first |

- A child that Odoo already has as its own product stays one. It is still updated, and the log names it.
- **A child got another option:** in Odoo, clear the *Internal Reference* of its variant, then save the product again.

### Categories

Switch on **Send product categories** (off by default). Odoo allows one internal category per product, so the deepest
Magento category is used, copied with its parents under `Magento`. It is set only when the product is created, as a
category can decide the accounts Odoo books on. Moving or renaming a category in Magento does not change the one in
Odoo. Website categories are not sent.

### Failed product exports

There is no admin list yet. The reason is in `var/log/magetips_odoo.log`, and email alerts report the failures. Fix the cause
and save the product again.

### Several consumers

Simple products are exported side by side, configurable ones one at a time, so that nothing is created twice in Odoo.

## Payment methods

**Add one (no code):** under **Payments to create in Odoo** press **Add payment method**, pick the Magento method and
enter the *short code* of an Odoo bank or cash journal. Save.

- Orders paid with it get a **draft** payment for the order total. Finance checks and posts it.
- Nothing is checked with the gateway, so export only statuses that mean "paid".
- Leave out methods that are paid later.

**Add gateway details (code):** to send, for example, your gateway's reference, write a mapper in your own module:

```php
use Magento\Sales\Api\Data\OrderInterface;
use MageTips\Odoo\Data\Odoo\TenderLine;
use MageTips\Odoo\Mapper\Payment\DefaultPaymentMapper;
use MageTips\Odoo\Mapper\Payment\PaymentMapperInterface;

class MyGatewayPaymentMapper implements PaymentMapperInterface
{
    public function __construct(private readonly DefaultPaymentMapper $defaultMapper)
    {
    }

    public function map(OrderInterface $order): TenderLine
    {
        $line = $this->defaultMapper->map($order);
        $reference = $order->getPayment()->getAdditionalInformation('gateway_reference');
        $line->setTransactionId($reference ?: null);

        return $line;
    }
}
```

and register it for the payment method code in your `etc/di.xml`:

```xml
<type name="MageTips\Odoo\Mapper\Payment\PaymentMapperPool">
    <arguments>
        <argument name="paymentMappers" xsi:type="array">
            <item name="my_gateway" xsi:type="object">Vendor\Module\Mapper\MyGatewayPaymentMapper</item>
        </argument>
    </arguments>
</type>
```

The method still needs its journal in the settings. Custom mappers apply to order payments, not to refunds.

## Admin pages

All under **Sales → Operations**.

![Admin menu](docs/images/admin-menu.png)

### Field mapping

Send extra Magento values to Odoo fields: one page each for orders, customers, billing and shipping addresses, order
lines and products. Rows marked *Built in* are filled by the connector.

![Order field mapping](docs/images/field-mapping.webp)

- Set a mapping for all stores, a website or a store view; the most specific wins (products: all stores only).
- Import and export as CSV. **Preview payload** shows what an order would send, without sending it.

### Payloads

See exactly what was sent, with personal data masked.

![Stored payload](docs/images/payload.webp)

## Good to know

- **Refunds:** items refunded before shipping are taken off the Odoo order, even with credit memo export off. As in
  Magento, a refund counts against shipped items first. If Odoo had not invoiced the order yet, delete the draft
  credit note.
- **Returns:** a return receipt is created only for "Return to Stock" in the admin, and not with stock direction
  Magento → Odoo.
- **Cancellations:** if Odoo already delivered the order, handle it there as a return.
- **Stock, Magento → Odoo:** simple storable products only, without lot or serial numbers.
- **Totals:** a difference above 0.05 between Magento and Odoo is shown as a warning.

## Commands

All start with `bin/magento magetips:odoo:`

| Command | Does |
|---|---|
| `status` | Overview of the queues |
| `requeue` | Publishes waiting orders; `--replay=<order number>` replays a dead one |
| `product:export` | `--all` or `--sku=` |
| `stock:export` | Sends changed stock; `--all` sends everything |
| `inbound:poll`, `inbound:requeue` | Fetch from Odoo now, retry failed imports |
| `mapping:fields <entity>` | Lists fields you can map |
| `cleanup` | Deletes old payloads |

Log files: `var/log/magetips_odoo.log` and `var/log/magetips_odoo_debug.log`.

## Not supported yet

- Currency conversion, gift cards, store credit, reward points, combined tax rates, fiscal positions.
- Updating existing Odoo customers, VAT numbers, waiting for payment before export.
- RMA requests, exchanges, linking a credit note to its Odoo invoice.
- Several warehouses; bundle and grouped parents; images, website categories.
- Bundles with dynamic price are untested.
- No admin list of failed product exports.
- Very large import backlogs; a shipment replayed after a crash can ship a partial delivery twice.

## For developers

Code is split into `Service/`, `Mapper/`, `Validator/`, `Exception/`, `Queue/`, `Repository/` and the usual entry
points. Unit tests run with Magento's `dev/tests/unit/phpunit.xml.dist`; integration tests use Magento's test
framework on an empty database with a fake Odoo. Tests are in `Test/`.

English and German are included.

## Licence

OSL 3.0, see [LICENSE](LICENSE).
