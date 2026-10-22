# silvershop-suite/order-admin

A modern, scannable **order-management screen** for [SilverShop](https://github.com/silvershop/silvershop-core).
It turns the dated, tab-sprawled CMS order edit form into one coherent screen — a summary header with the
money and status at a glance, grouped sections, and (in later slices) quick actions and an activity
timeline — **unifying** the SilverShop financial / fulfilment add-ons (invoicing, ledger, shipping-labels,
payments) instead of adding yet more tabs.

Requires SilverStripe CMS 6 and PHP 8.3+. The screen is built on
[`silvershop-suite/cms-ui`](https://github.com/silvershop-suite/silvershop-cms-ui) layout primitives (a hard
dependency): the responsive `GridLayoutField`, the `PanelField` card, the `ss-badge` status pills and the
Lucide `ss-icon-*` webfont.

## Status

**Phase 1 — pixel-faithful static scaffold of `Root.Main`.** The Order edit screen's content area is
rebuilt to the approved **cms-ui native-blend** design (`work/order-admin-design/order-main-cmsui-v4.html`)
within the stock Silverstripe 6 admin chrome (tabs stay on top). It adds no database fields and only touches
a tab/field when it exists, so it is safe on any combination of installed modules and works on a core-only
install.

`OrderAdminExtension::updateCMSFields()` (running **after** the feature modules) replaces core's scaffolded
`Root.Main` fields with **one full-width `GridLayoutField`** — a 2fr/1fr split (12-col `col-8` / `col-4`) of
two independent rails of `PanelField` cards:

- **Left rail:** info summary → order-status stepper → line items → payments → shipping | billing address →
  fulfilment → activity.
- **Right rail:** customer → checkout note → pinned note → order actions → documents.

Each card's body is a `LiteralField` that renders a per-section template under
`templates/SilverShop/OrderAdmin/Includes/`, so panels can be taken live **one at a time** in Phase 2
without touching the surrounding layout.

### Panel status — functional vs static (Phase 1)

| Panel | State | Notes |
|---|---|---|
| **Summary / info card** | **functional** | Reused `OrderSummaryHeader.ss`, aligned to v4: the order's real reference / placed date / locale / currency / storefront link, the **derived status / payment / fulfilment `ss-badge`s** (token + Lucide glyph via the `OrderAdmin*Token()` / `OrderAdmin*Glyph()` helpers), and the **Subtotal · Total · Paid · Outstanding · Items** totals strip from `Order::TotalPaid()` / `TotalOutstanding()`. |
| **Payment summary** (in Payments) | **functional** | Reused `OrderPaymentSummary.ss`, aligned to v4: real Paid / Outstanding + a progress bar (`OrderAdminPaidPercent()`) + a settled/partial badge. |
| **Status stepper** | static | v4 read-only stepper markup. |
| **Line items** | static | v4 styled table (thumbs / SKU / totals). |
| **Payments** (table) | static | v4 payments table; the functional summary strip is included below it. |
| **Shipping / Billing address** | static | v4 address cards with head Edit buttons. |
| **Fulfilment** | static | v4 facts grid (tracking / label / packing slip / dispatched). |
| **Activity** | static | v4 composer + event feed. |
| **Customer** | static | v4 identity card + "Customer details" foldout. |
| **Checkout note / Pinned note** | static | v4 callout cards (yellow sticky / neutral accent). |
| **Order actions** | static | v4 primary status-advance row + grouped document / customer / payment / status rows. |
| **Documents** | static | v4 compact documents card (empty state). |

**Preserved functional building blocks (unchanged, re-wired into the panels in Phase 2):** the guided status
quick-change actions (`updateCMSActions()` + the `doOrderAdminMark*` / `doOrderAdminCancel` handlers — still
in the stock action bar for now), the `SHOP_MANAGE_ORDERS` permission gate, the address clone-on-write
service + item-request (`AddressCloneService` / `OrderAddressItemRequest`), and the derived display helpers.
The feature modules' flat tabs are still re-grouped into **Documents** / **Adjustments** (each guarded,
a no-op when the source tab is absent); the ledger audit tab is left in place.

**Styling:** the v4 design CSS is ported into `client/css/order-admin.css`, every rule scoped under the
`.order-admin` wrapper (the outer `GridLayoutField`), in `em` units, building on cms-ui's `.ss-panel*` /
`.ss-badge*` / `--ss-*` tokens (only the few v4 refinements cms-ui does not yet ship are added — the head
min-height, the `.ss-panel__icon` / `.ss-panel__foot`, the `.ss-badge__icon` slot, and the `.oa-*`
components). Icons are the cms-ui Lucide webfont (`<i class="ss-icon ss-icon-{name}">`). CSS + JS are injected
only within the Orders section of the CMS.

> The old entwine status-tint JS (`client/js/order-admin.js`) targets the previous `.ssoa-*` hooks, which the
> scaffold no longer renders, so it is inert in Phase 1. The status-tint / pill-sync behaviour returns when
> the status dropdown goes functional inside the Order actions panel (Phase 2); the Customer "details"
> foldout needs no JS (native `<details>`).

### Phase 2 — functional swaps (TODO)

Take each static panel live, keeping its `PanelField` chrome identical (swap the body `LiteralField` for the
real field/grid). Ordered roughly by dependency:

- [ ] **Line items** — swap the static table for the real `Items` `GridField` (`GridFieldEditableColumns`
      quantity on a `Cart`, read-only `GridFieldDataColumns` once placed), styled to the v4 table. Restore the
      cart-vs-placed tests.
- [ ] **Payments** — swap the static table for the relocated omnipay `Payments` `GridField` (keep the field
      named for the core relocation anchor, or relocate it explicitly), with `addStatusBadges()` /
      `colorRowsByStatus()` + the omnipay refund / capture row actions.
- [ ] **Addresses** — restore the editable `HasOneButtonField`s (clone-on-write via
      `OrderAddressItemRequest`) behind the head Edit action.
- [ ] **Order actions** — move the guided status transitions out of the stock action bar into the panel's
      primary row (cms-actions `FormAction`s), and wire the module action rows (invoice / label / packing
      slip / send email / refund / cancel), each `moduleexists`/permission-guarded + state-aware. Wire the
      "Set status manually" dropdown (saved by Save, no side-effects).
- [ ] **Customer** — drive from the order's `Member` / `LatestEmail` / phone + two new member stats helpers
      (order count + lifetime value) for the foldout.
- [ ] **Checkout note / Activity / Pinned notes** — the `OrderTimelineProvider` feed + the private/customer
      Add-note box (writes `OrderStatusLog`; core `log_status` stays off), the checkout note from
      `Order.Notes`, and the proposed `OrderStatusLog.Pinned` flag for pinned notes.
- [ ] **Fulfilment / Documents** — drive from `Order.Printed` / `Dispatched` + the shipping-labels accessors,
      and list invoicing `Invoices()` / `CreditMemos()` + shipping-labels `ShippingLabels()`.
- [ ] **State awareness** — render the current order's real flow state (the stepper / badges / action rows
      change with status) instead of the fixed demo state.
- [ ] **cms-ui additions** (coordinate with `silvershop-suite/cms-ui`) — `PanelField::setIcon()` / `setFoot()` /
      `setNote()`, the `ss-badge` leading-icon slot and a `DBStatusBadge`, so the panel heads + badges move
      from hand-rolled markup to cms-ui primitives (MAPPING-cmsui.md §12 / §14).
- [ ] **i18n** — the static panels carry hard-coded demo copy; translate via `_t()` (lang ×6) as each goes
      functional.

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
