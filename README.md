# silvershop-suite/order-admin

A modern, scannable **order-management screen** for [SilverShop](https://github.com/silvershop/silvershop-core).
It turns the dated, tab-sprawled CMS order edit form into one coherent screen — a summary header with the
money and status at a glance, grouped sections, and (in later slices) quick actions and an activity
timeline — **unifying** the SilverShop financial / fulfilment add-ons (invoicing, ledger, shipping-labels,
payments) instead of adding yet more tabs.

Requires SilverStripe CMS 6 and PHP 8.3+.

## Status

**v1 (this release) — summary header + grouped cards + status quick-change + editability.** It adds no
database fields and only touches a tab/field when it exists, so it is safe on any combination of installed
modules and works on a core-only install.

What v1 does, via one `Extension` on `SilverShop\Model\Order` that runs **after** the feature modules:

- **Summary header** at the top of *Root.Main* — a read-only `LiteralField` rendered from an overridable
  template showing: order reference, placed date, locale/currency, a storefront link; a colored **status
  pill**; a **derived payment pill** (Unpaid / Partially paid / Paid, from `Total()` vs the captured paid
  amount); a **derived fulfilment pill** (Unfulfilled / Printed / Dispatched, from the lifecycle datetimes);
  the customer; and a money block surfacing **Subtotal · Total · Paid · Outstanding · item count** using the
  already-computed `Order::TotalPaid()` / `Order::TotalOutstanding()`.
- **Main restructured into cards** — core's read-only receipt HTML becomes a styled **line-items GridField**
  (inline-editable quantity on a *Cart* only; read-only on a placed order — a frozen financial record); a
  compact **payment summary** card; the addresses become editable **`HasOneButtonField`s** (see
  clone-on-write below); and **Notes** is an always-on, editable field.
- **Status pill + guided quick-change** — the scaffolded Status dropdown is tinted to the current status and
  kept in sync with the summary pill, and guided **Mark paid / processing / sent / cancel** actions are added
  to the action bar (via `lekoala/silverstripe-cms-actions`). They are state-aware (only valid forward
  transitions are shown), set the relevant fulfilment datetime, and record a **private** status-log note
  (never emailing the customer). They are gated on the dedicated **`SHOP_MANAGE_ORDERS`** permission,
  falling back to CMS edit access.
- **Address clone-on-write** — editing a placed order's shipping/billing address snapshots the shared
  `Address` record into a new, order-owned copy and re-points only this order, so the member's default
  address (and any other order referencing the same row) is never mutated. Carts, and addresses only one
  order references, are edited in place.
- **Re-grouped tabs** — invoicing's *Invoices* / *Credit memos* and shipping-labels' *Shipping labels* /
  *Packing slip* become one nested **Documents** tab; core's *Modifiers* and discounts' *Discounts* become
  one **Adjustments** tab. The ledger audit tab is left in place. Each move is guarded and is a no-op when
  the source tab is absent.
- **Scoped admin CSS + JS** — injected only within the Orders section of the CMS (vanilla / jQuery.entwine,
  no React), styled to match the native SilverStripe admin.

### Not yet implemented (later slices — see the project plan)

- **v2 — Module quick-actions** (create & print invoice, create label + packing slip, send email) and
  **refund**. Refunds will share one per-line refund/return model with `silvershop-suite/withdrawal` and the
  invoicing credit-memos, so they are designed separately rather than rushed in.
- **v3 — Activity timeline** (`OrderTimelineProvider` contract + per-module guarded providers) and the
  private-vs-customer *Add note* box. The timeline is synthesized — core `log_status` stays off.
- **v4 — List view** extra columns (paid / outstanding / derived payment & fulfilment status / item count),
  preset status segments, and bulk actions; plus manual/phone order creation (a later `order-create` slice).

## Permissions

The guided status actions require the **`SHOP_MANAGE_ORDERS`** permission (assign it under *Security → Groups
→ Permissions → Shop*). Members without it fall back to CMS edit access to the Orders admin, so the feature
works out of the box; administrators always have access.

## Install

```bash
composer require silvershop-suite/order-admin
```

The feature modules are optional — install any of these to light up their section of the screen:

```bash
composer require silvershop-suite/invoicing silvershop-suite/ledger silvershop-suite/shipping-labels
```

## How it composes

The extension registers to run **after** `silvershop-suite/invoicing`, `silvershop-suite/ledger` and
`silvershop-suite/shipping-labels` (see `_config/config.yml`), so the tabs it re-groups are already present. It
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

## Credits

Built and maintained by **Remy Vaartjes** (<remy@xd.nl>) — part of the **SilverShop-Suite**.
