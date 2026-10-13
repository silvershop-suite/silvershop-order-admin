# silvershop/order-admin

A modern, scannable **order-management screen** for [SilverShop](https://github.com/silvershop/silvershop-core).
It turns the dated, tab-sprawled CMS order edit form into one coherent screen — a summary header with the
money and status at a glance, grouped sections, and (in later slices) quick actions and an activity
timeline — **unifying** the SilverShop financial / fulfilment add-ons (invoicing, ledger, shipping-labels,
payments) instead of adding yet more tabs.

Requires SilverStripe CMS 6 and PHP 8.3+.

## Status

**v1 (this release) — the decision-independent base.** It is additive and purely presentational: it adds
no database fields, mutates no data, and only touches a tab when that tab actually exists, so it is safe on
any combination of installed modules.

What v1 does, via one `Extension` on `SilverShop\Model\Order` that runs **after** the feature modules:

- **Summary header** at the top of *Root.Main* — a read-only `LiteralField` rendered from an overridable
  template showing: order reference, placed date, locale/currency, a storefront link; a colored **status
  pill**; a **derived payment pill** (Unpaid / Partially paid / Paid, from `Total()` vs the captured paid
  amount); a **derived fulfilment pill** (Unfulfilled / Printed / Dispatched, from the lifecycle datetimes);
  the customer; and a money block surfacing **Subtotal · Total · Paid · Outstanding · item count** using the
  already-computed `Order::TotalPaid()` / `Order::TotalOutstanding()`.
- **Re-grouped tabs** — the flat top-level tabs the add-ons push are collapsed into coherent sections:
  invoicing's *Invoices* / *Credit memos* and shipping-labels' *Shipping labels* / *Packing slip* become one
  nested **Documents** tab; core's *Modifiers* and discounts' *Discounts* become one **Adjustments** tab. The
  ledger audit tab is left in place. Each move is guarded and is a no-op when the source tab is absent.
- **Scoped admin CSS** — injected only within the Orders section of the CMS, styled to match the native
  SilverStripe admin.

### Not yet implemented (later, decision-dependent slices — see the project plan)

- **v2 — Quick-action bar** (create & print invoice, create label + packing slip, send email, refund, add
  note), via `lekoala/silverstripe-cms-actions`.
- **v3 — Activity timeline** (`OrderTimelineProvider` contract + per-module guarded providers) and the
  private-vs-customer *Add note* box.
- **v4 — List view** extra columns (paid / outstanding / derived payment & fulfilment status / item count),
  preset status segments, and bulk actions.

## Install

```bash
composer require silvershop/order-admin
```

The feature modules are optional — install any of these to light up their section of the screen:

```bash
composer require silvershop/invoicing silvershop/ledger silvershop/shipping-labels
```

## How it composes

The extension registers to run **after** `silvershop/invoicing`, `silvershop/ledger` and
`silvershop/shipping-labels` (see `_config/config.yml`), so the tabs it re-groups are already present. It
reads only those modules' existing relations/accessors and never edits them.

## Overriding the header

Copy `templates/SilverShop/OrderAdmin/Includes/OrderSummaryHeader.ss` into your project's theme/templates to
customise the summary header.

## Development

```bash
composer install
composer lint    # PHP_CodeSniffer (PSR-12)
composer stan    # PHPStan (silverstan) level 5
composer test    # PHPUnit (SQLite in-memory)
```

## Licence

BSD-3-Clause.
