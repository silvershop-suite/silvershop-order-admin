# silvershop-suite/order-admin

One clear **order screen** for [SilverShop](https://github.com/silvershop/silvershop-core) on Silverstripe CMS 6, in place
of the order form with its many tabs: the money and the status at a glance, the lines, payments, addresses, delivery or
pickup, notes and documents, and the actions to move an order along. The order modules of the suite (invoicing, ledger,
shipping labels, click-and-collect, delivery-scheduling, personalisation, ...) show up in it when they are installed.

![The order screen: summary, status, lines, payments and order actions](docs/images/order-admin.png)

Requires PHP 8.3+ and [`silvershop-suite/cms-ui`](https://github.com/silvershop-suite/silvershop-cms-ui) (panels, badges,
icons).

## The screen

The **Main** tab of an order, in two columns.

| Left | Right |
|---|---|
| Summary: reference, placed, totals, paid and outstanding, status, payment and fulfilment badges | Customer: name, email, phone, earlier orders |
| Status: Placed → Paid → Processing → Sent → Complete | The customer's note from the checkout, when there is one |
| Lines with photo, SKU, prices, and the personal text of a line (personalisation) | Pinned notes, each in its own panel |
| Payments with paid and outstanding | Order actions: the next status, setting a status by hand, cancelling, links to the modules |
| Delivery and invoice address, each with Edit | Documents: invoices, credit notes, labels |
| Fulfilment: tracking, label, packing slip and dispatch; for a pickup order the store, its state (not ready yet, ready, collected) and the pickup day; the delivery or pickup day from delivery-scheduling | |
| Activity: notes (private or visible to the customer) and status changes | |

- A placed order's lines are read-only. Editing an address of a placed order saves a copy on the order, so the
  customer's address book stays as it was.
- The status buttons go through `Order::setStatus()`, so an order workflow (silvershop-suite/order-workflow) can refuse a
  step; the screen then says why.
- The tabs of other modules are grouped under **Documents** and **Adjustments**; **Payments** has refund, capture and
  void per payment, through Omnipay.

## Permissions

The status actions, notes and address edits need the **`SHOP_MANAGE_ORDERS`** permission (*Security → Groups →
Permissions → Shop*). Access to the Orders section of the CMS counts too, so it works without setting anything;
administrators always may. Without either, the screen is read-only.

## Install

```bash
composer require silvershop-suite/order-admin
```

The other modules are optional; each shows up in the screen when it is installed, for example:

```bash
composer require silvershop-suite/invoicing silvershop-suite/shipping-labels silvershop-suite/click-and-collect
```

## How it composes

The screen is built after `silvershop-suite/invoicing`, `silvershop-suite/ledger` and `silvershop-suite/shipping-labels`
(see `_config/config.yml`), so the tabs it groups already exist. It only reads what the other modules offer on the order
(`IsPickup()`, `PickupLocationSummary()`, `SelectedWindowSummary()`, `PersonalisationSummary()`, ...) and never changes it.

A module can put rows under a line, as label and value, with an `OrderItem` extension method:

```php
public function updateOrderAdminLineDetails(ArrayList $details): void
{
    $details->push(ArrayData::create(['Label' => 'Attendee 1', 'Value' => 'Anna Jansen']));
}
```

`silvershop-suite/courses` (1.1.0+) does this with the attendees of a booking. The values are escaped.

## Templates

Each panel is a template under `templates/SilverShop/OrderAdmin/` (`Form/` for the panels, `Includes/` for the summary).
Copy one to the same path in your project's templates to change it.

## Development

```bash
composer install
composer lint    # PHP_CodeSniffer (PSR-12)
composer stan    # PHPStan (silverstan) level 5
composer test    # PHPUnit (SQLite in-memory)
```

## Licence

BSD-3-Clause.

## Credits

Built and maintained by **Remy Vaartjes** (<remy@xd.nl>) — part of the **SilverShop-Suite**.
