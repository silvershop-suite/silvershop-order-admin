<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use SilverShop\Model\Order;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CheckoutPage;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;
use SilverStripe\Security\Security;
use Throwable;

/**
 * Restructures the SilverShop order edit form into one scannable order-management screen:
 *
 *  - a full-width SUMMARY HEADER at the top of Root.Main (order reference, a colored status pill,
 *    derived payment + fulfilment pills, the customer, and the money block incl. the already-computed
 *    {@link Order::TotalPaid()} / {@link Order::TotalOutstanding()}); and
 *  - a RE-GROUP of the sprawl of top-level tabs the feature modules push into coherent sections:
 *    invoicing + shipping-labels tabs collapse into a single nested "Documents" tab, and the
 *    Modifiers + Discounts tabs collapse into one "Adjustments" tab.
 *
 * This is the decision-independent v1 slice. It is additive and purely presentational: it adds no
 * $db, mutates no data, and touches a tab only when {@link FieldList::fieldByName()} reports it exists,
 * so a core-only install still gets the header while a fully-loaded install gets the re-group. The
 * extension is registered to run AFTER the feature modules (see _config/config.yml) so the tabs it
 * re-groups are already present.
 *
 * The quick-action bar, live timeline, status transitions, refunds and list bulk actions are later,
 * decision-dependent slices and are deliberately NOT implemented here.
 *
 * @extends Extension<Order>
 */
class OrderAdminExtension extends Extension
{
    /**
     * Status => pill css modifier. Drives the colored status pill in the summary header.
     *
     * @var array<string, string>
     */
    private const STATUS_CLASSES = [
        'Unpaid' => 'unpaid',
        'Paid' => 'paid',
        'Processing' => 'processing',
        'Sent' => 'sent',
        'Complete' => 'complete',
        'AdminCancelled' => 'cancelled',
        'MemberCancelled' => 'cancelled',
        'Cart' => 'neutral',
    ];

    /**
     * Small tolerance so floating-point money comparisons don't misreport a fully-paid order as partial.
     */
    private const MONEY_EPSILON = 0.005;

    public function updateCMSFields(FieldList $fields): void
    {
        $order = $this->getOwner();

        // The header surfaces persisted, computed values (reference, totals, paid/outstanding), so it is
        // only meaningful once the order exists in the database.
        if (!$order->isInDB()) {
            return;
        }

        $this->addSummaryHeader($fields);
        $this->regroupSections($fields);
    }

    /**
     * Insert the summary header as a read-only LiteralField at the very top of Root.Main.
     */
    private function addSummaryHeader(FieldList $fields): void
    {
        if (!$fields->fieldByName('Root.Main')) {
            return;
        }
        // Idempotent: never add the header twice.
        if ($fields->fieldByName('Root.Main.OrderAdminSummary')) {
            return;
        }

        $html = (string) $this->getOwner()->renderWith('SilverShop\\OrderAdmin\\Includes\\OrderSummaryHeader');

        // Place it before the Status dropdown when present, otherwise it is appended to Main.
        $fields->addFieldToTab('Root.Main', LiteralField::create('OrderAdminSummary', $html), 'Status');
    }

    /**
     * Collapse the feature modules' flat top-level tabs into coherent sections. Every move is a no-op
     * when the source tab is absent, so this is safe on any combination of installed modules.
     */
    private function regroupSections(FieldList $fields): void
    {
        // --- Documents: a nested tab set, created only when at least one document source is present. ---
        $this->moveTabInto($fields, 'Root.Invoices', 'Root.Documents.Invoices', $this->label('TAB_INVOICES', 'Invoices'));
        $this->moveTabInto($fields, 'Root.CreditMemos', 'Root.Documents.CreditMemos', $this->label('TAB_CREDIT_MEMOS', 'Credit memos'));
        $this->moveTabInto($fields, 'Root.ShippingLabels', 'Root.Documents.ShippingLabels', $this->label('TAB_SHIPPING_LABELS', 'Shipping labels'));
        $this->moveTabInto($fields, 'Root.PackingSlip', 'Root.Documents.PackingSlip', $this->label('TAB_PACKING_SLIP', 'Packing slip'));

        $documents = $fields->fieldByName('Root.Documents');
        if ($documents instanceof TabSet) {
            $documents->setTitle($this->label('TAB_DOCUMENTS', 'Documents'));
        }

        // --- Adjustments: one flat tab holding Modifiers (always present) + Discounts (when installed). ---
        $this->moveTabInto($fields, 'Root.Modifiers', 'Root.Adjustments');
        $this->moveTabInto($fields, 'Root.Discounts', 'Root.Adjustments');

        $adjustments = $fields->fieldByName('Root.Adjustments');
        if ($adjustments instanceof Tab) {
            $adjustments->setTitle($this->label('TAB_ADJUSTMENTS', 'Adjustments'));
        }
    }

    /**
     * Move every child field out of $fromTabPath into $toTabPath, then drop the emptied source tab.
     * Creating $toTabPath lazily means the destination tab/tab-set only ever appears when something was
     * actually moved into it.
     */
    private function moveTabInto(FieldList $fields, string $fromTabPath, string $toTabPath, ?string $toTabTitle = null): void
    {
        $fromTab = $fields->fieldByName($fromTabPath);
        if (!$fromTab instanceof Tab) {
            return;
        }

        // Snapshot before mutating — moving fields changes the list we would otherwise be iterating.
        $children = $fromTab->getChildren()->toArray();
        foreach ($children as $child) {
            $fields->removeFieldFromTab($fromTabPath, $child->getName());
            $fields->addFieldToTab($toTabPath, $child);
        }

        $this->removeEmptyTab($fields, $fromTabPath);

        if ($children !== [] && $toTabTitle !== null) {
            $destination = $fields->fieldByName($toTabPath);
            if ($destination instanceof Tab) {
                $destination->setTitle($toTabTitle);
            }
        }
    }

    /**
     * Remove a now-empty tab from its parent tab set.
     */
    private function removeEmptyTab(FieldList $fields, string $tabPath): void
    {
        $position = strrpos($tabPath, '.');
        if ($position === false) {
            return;
        }

        $parentPath = substr($tabPath, 0, $position);
        $leaf = substr($tabPath, $position + 1);

        $parent = $fields->fieldByName($parentPath);
        if ($parent instanceof TabSet && $parent->fieldByName($leaf)) {
            $parent->removeByName($leaf);
        }
    }

    /* =====================================================================
     * Derived, read-only display helpers used by the summary-header template.
     * All are pure functions of data already on the order — no writes, no
     * side effects, no dependency on an optional module.
     * ===================================================================== */

    /**
     * Pill css modifier for the current order status (e.g. "processing", "cancelled").
     */
    public function OrderAdminStatusClass(): string
    {
        return self::STATUS_CLASSES[(string) $this->getOwner()->Status] ?? 'neutral';
    }

    /**
     * Derived payment state key: "unpaid" | "partial" | "paid". Refund handling is a later slice
     * (it is coupled to the refund decision), so this v1 derivation is purely money-based.
     */
    public function OrderAdminPaymentState(): string
    {
        $order = $this->getOwner();

        $total = (float) $order->Total();
        // Total - TotalOutstanding(includeAuthorized: false) == captured TotalPaid, without reaching for
        // the omnipay Payable method directly (keeps this pure and statically analysable).
        $paid = $total - (float) $order->TotalOutstanding(false);

        if ($total <= self::MONEY_EPSILON) {
            return 'paid';
        }
        if ($paid <= self::MONEY_EPSILON) {
            return 'unpaid';
        }
        if ($paid + self::MONEY_EPSILON >= $total) {
            return 'paid';
        }

        return 'partial';
    }

    public function OrderAdminPaymentLabel(): string
    {
        return match ($this->OrderAdminPaymentState()) {
            'paid' => $this->label('PAYMENT_PAID', 'Paid'),
            'unpaid' => $this->label('PAYMENT_UNPAID', 'Unpaid'),
            default => $this->label('PAYMENT_PARTIAL', 'Partially paid'),
        };
    }

    public function OrderAdminPaymentClass(): string
    {
        return $this->OrderAdminPaymentState();
    }

    /**
     * Derived fulfilment state key from the lifecycle datetimes: "dispatched" | "printed" | "unfulfilled".
     */
    public function OrderAdminFulfilmentState(): string
    {
        $order = $this->getOwner();

        if ($order->Dispatched) {
            return 'dispatched';
        }
        if ($order->Printed) {
            return 'printed';
        }

        return 'unfulfilled';
    }

    public function OrderAdminFulfilmentLabel(): string
    {
        return match ($this->OrderAdminFulfilmentState()) {
            'dispatched' => $this->label('FULFIL_DISPATCHED', 'Dispatched'),
            'printed' => $this->label('FULFIL_PRINTED', 'Printed'),
            default => $this->label('FULFIL_UNFULFILLED', 'Unfulfilled'),
        };
    }

    public function OrderAdminFulfilmentClass(): string
    {
        return match ($this->OrderAdminFulfilmentState()) {
            'dispatched' => 'complete',
            'printed' => 'sent',
            default => 'neutral',
        };
    }

    /**
     * A safe storefront link for the "View order on site" affordance.
     *
     * {@link Order::Link()} fatals when the storefront pages it points at are absent (an admin-only
     * install, or a test database), so the relevant page's existence is checked first and any residual
     * failure is swallowed — the link is a convenience, never a reason to break the edit form.
     */
    public function OrderAdminStorefrontLink(): string
    {
        $order = $this->getOwner();
        if (!$order->isInDB()) {
            return '';
        }

        // In the CMS the current user is the logged-in admin, so Order::Link() uses the Account page;
        // without a user (e.g. tests) it uses the Checkout page. Only proceed when that page exists.
        $pageExists = Security::getCurrentUser()
            ? AccountPage::get()->exists()
            : CheckoutPage::get()->exists();
        if (!$pageExists) {
            return '';
        }

        try {
            return (string) $order->Link();
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Translated label helper, keyed under this class.
     */
    private function label(string $key, string $default): string
    {
        return _t(self::class . '.' . $key, $default);
    }
}
