<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use LeKoala\CmsActions\CustomAction;
use SilverShop\Admin\OrdersAdmin;
use SilverShop\HasOneField\HasOneButtonField;
use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverShop\OrderAdmin\Form\OrderAddressItemRequest;
use SilverShop\OrderAdmin\Security\OrderAdminPermissionProvider;
use SilverShop\OrderAdmin\Service\AddressCloneService;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CheckoutPage;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Forms\GridField\GridFieldDeleteAction;
use SilverStripe\Forms\GridField\GridFieldDetailForm;
use SilverStripe\Forms\GridField\GridFieldPaginator;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;
use SilverStripe\Forms\TextareaField;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use Symbiote\GridFieldExtensions\GridFieldEditableColumns;
use Throwable;

/**
 * Restructures the SilverShop order edit form into one scannable order-management screen (the v1 slice,
 * per journal/PLAN-order-admin.md §SLICES and the Q1–Q9 decisions of 2026-10-16):
 *
 *  - a full-width SUMMARY HEADER at the top of Root.Main (order reference, a colored status pill, derived
 *    payment + fulfilment pills, the customer, and the money block incl. the computed
 *    {@link Order::TotalPaid()} / {@link Order::TotalOutstanding()});
 *  - a RE-GROUP of the feature modules' flat top-level tabs into coherent sections (Documents, Adjustments);
 *  - the Main tab restructured into CARDS: a styled line-items {@link GridField} (editable quantity only on
 *    a Cart, read-only on a placed order — Q2), a payment summary, editable addresses via
 *    {@link HasOneButtonField} with clone-on-write (Q6) and an always-on Notes field; and
 *  - a colored status pill with GUIDED QUICK-CHANGE actions (Mark paid / processing / sent / cancel) added
 *    to the edit-form action bar via lekoala/cms-actions and gated on the dedicated SHOP_MANAGE_ORDERS
 *    permission (Q8), falling back to CMS edit access.
 *
 * It adds no $db and mutates data only through the explicit, permission-gated quick-change actions and the
 * normal form save; it touches a tab/field only when it exists, so a core-only install still gets the
 * header, cards and status quick-change while a fully-loaded install also gets the re-group. The extension
 * is registered to run AFTER the feature modules (see _config/config.yml).
 *
 * The quick-action bar for modules (invoicing/labels/email/refund), the activity timeline and the list/bulk
 * view are later slices (v2–v4) and are deliberately NOT implemented here.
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
        $this->enhanceStatusField($fields);
        $this->buildItemsCard($fields);
        $this->buildPaymentSummary($fields);
        $this->buildAddressesCard($fields);
        $this->buildNotesCard($fields);
    }

    /**
     * Add the guided status quick-change actions to the order edit-form action bar (lekoala/cms-actions).
     * They are state-aware (only the sensible forward transitions for the current status are shown) and
     * gated on {@link self::canManageOrders()}, so they vanish entirely for a member without the permission.
     */
    public function updateCMSActions(FieldList $actions): void
    {
        $order = $this->getOwner();
        if (!$order->isInDB() || !$this->canManageOrders()) {
            return;
        }

        $status = (string) $order->Status;

        if ($status === 'Unpaid') {
            $actions->push($this->statusAction('doOrderAdminMarkPaid', $this->label('ACTION_MARK_PAID', 'Mark as paid'), 'accept'));
        }
        if (in_array($status, ['Unpaid', 'Paid'], true)) {
            $actions->push($this->statusAction('doOrderAdminMarkProcessing', $this->label('ACTION_MARK_PROCESSING', 'Mark as processing'), 'cog'));
        }
        if (in_array($status, ['Paid', 'Processing'], true)) {
            $actions->push($this->statusAction('doOrderAdminMarkSent', $this->label('ACTION_MARK_SENT', 'Mark as sent'), 'truck'));
        }
        if (!in_array($status, ['AdminCancelled', 'MemberCancelled', 'Cart'], true)) {
            $cancel = $this->statusAction('doOrderAdminCancel', $this->label('ACTION_CANCEL', 'Cancel order'), 'cancel');
            $cancel->setConfirmation($this->label('CONFIRM_CANCEL', 'Cancel this order? Its status will be set to “Admin cancelled”.'));
            $actions->push($cancel);
        }
    }

    private function statusAction(string $name, string $title, string $icon): CustomAction
    {
        $action = CustomAction::create($name, $title);
        $action->setButtonIcon($icon);
        $action->addExtraClass('ssoa-action ssoa-action--' . $name);

        return $action;
    }

    /* =====================================================================
     * Guided status quick-change handlers (dispatched by cms-actions to the
     * Order; each re-checks the permission and the transition precondition).
     * ===================================================================== */

    /**
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminMarkPaid($data = null, $form = null, $controller = null): string
    {
        return $this->guardedTransition(['Unpaid'], 'Paid', null);
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminMarkProcessing($data = null, $form = null, $controller = null): string
    {
        return $this->guardedTransition(['Unpaid', 'Paid'], 'Processing', null);
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminMarkSent($data = null, $form = null, $controller = null): string
    {
        return $this->guardedTransition(['Paid', 'Processing'], 'Sent', 'Dispatched');
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminCancel($data = null, $form = null, $controller = null): string
    {
        return $this->guardedTransition(['Unpaid', 'Paid', 'Processing', 'Sent', 'Complete'], 'AdminCancelled', null);
    }

    /**
     * Apply a guided status transition: permission-gated, precondition-checked (never moves backwards),
     * sets the relevant fulfilment datetime, writes the order (so core's own status hooks fire) and records
     * a PRIVATE admin note on the order status log (SentToCustomer = false — the timeline is synthesized and
     * core's log_status stays off per Q4, so this note never emails the customer).
     *
     * @param list<string> $allowedFrom
     */
    public function guardedTransition(array $allowedFrom, string $to, ?string $dateField): string
    {
        $order = $this->getOwner();

        if (!$this->canManageOrders()) {
            return $this->label('DENIED', 'You do not have permission to change this order\'s status.');
        }

        $from = (string) $order->Status;
        if (!in_array($from, $allowedFrom, true)) {
            return _t(
                self::class . '.CANNOT_TRANSITION',
                'Cannot change status from “{from}” here.',
                ['from' => $order->getStatusI18N()]
            );
        }

        $order->setField('Status', $to);
        if ($dateField !== null && empty($order->getField($dateField))) {
            $order->setField($dateField, DBDatetime::now()->Rfc2822());
        }
        $order->write();

        $this->logAdminStatusNote($from, $to);

        return _t(
            self::class . '.MARKED',
            'Order marked as “{status}”.',
            ['status' => $order->getStatusI18N()]
        );
    }

    /**
     * Record a private, non-emailing admin note of a status change on the order's status log. Written
     * directly (OrderStatusLog blocks canCreate for the CMS, but a direct write is intended here) with
     * SentToCustomer / VisibleToCustomer explicitly false.
     */
    private function logAdminStatusNote(string $from, string $to): void
    {
        $order = $this->getOwner();
        if (!$order->isInDB()) {
            return;
        }

        $log = OrderStatusLog::create();
        $log->setField('OrderID', $order->ID);
        $log->setField('Title', _t(
            self::class . '.LOG_TITLE',
            'Status changed: {from} → {to}',
            ['from' => $from, 'to' => $to]
        ));
        $log->setField('Note', _t(
            self::class . '.LOG_NOTE',
            'Changed from the order admin quick-change.'
        ));
        $log->setField('SentToCustomer', false);
        $log->setField('VisibleToCustomer', false);
        $log->write();
    }

    /**
     * SHOP_MANAGE_ORDERS gate (Q8), falling back to CMS edit access to the Orders admin so the feature
     * works out of the box while remaining assignable to a specific group. Admins pass automatically.
     */
    public function canManageOrders(?Member $member = null): bool
    {
        $member = $member ?: Security::getCurrentUser();

        if (Permission::checkMember($member, OrderAdminPermissionProvider::MANAGE_ORDERS)) {
            return true;
        }

        return (bool) Permission::checkMember($member, 'CMS_ACCESS_' . OrdersAdmin::class);
    }

    /* =====================================================================
     * Main-tab cards.
     * ===================================================================== */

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
     * Flag the scaffolded Status dropdown so the admin JS can colour it and keep the header pill in sync.
     */
    private function enhanceStatusField(FieldList $fields): void
    {
        $status = $fields->dataFieldByName('Status');
        if ($status instanceof DropdownField) {
            $status->addExtraClass('ssoa-status-select');
            $status->setAttribute('data-ssoa-status', (string) $this->getOwner()->Status);
        }
    }

    /**
     * Replace core's read-only receipt HTML ("Content" LiteralField) with a styled line-items grid:
     * editable quantity on a Cart (Q2), read-only on a placed order (a frozen financial record). The field
     * keeps the name "Content" so core's post-hook relocation of the Payments grid still finds its anchor.
     */
    private function buildItemsCard(FieldList $fields): void
    {
        if (!$fields->fieldByName('Root.Main.Content')) {
            return;
        }

        $order = $this->getOwner();
        $title = $this->label('LINE_ITEMS', 'Line items');

        if ($order->IsCart()) {
            $config = GridFieldConfig::create()
                ->addComponent($columns = GridFieldEditableColumns::create())
                ->addComponent(GridFieldDeleteAction::create())
                ->addComponent(GridFieldPaginator::create(50));
            $columns->setDisplayFields([
                'TableTitle' => ['title' => $this->label('COL_PRODUCT', 'Product'), 'field' => ReadonlyField::class],
                'UnitPrice' => ['title' => $this->label('COL_UNIT_PRICE', 'Unit price'), 'field' => ReadonlyField::class],
                'Quantity' => ['title' => $this->label('COL_QTY', 'Qty'), 'field' => NumericField::class],
            ]);
        } else {
            $config = GridFieldConfig::create()
                ->addComponent($columns = GridFieldDataColumns::create())
                ->addComponent(GridFieldPaginator::create(50));
            $columns->setDisplayFields([
                'TableTitle' => $this->label('COL_PRODUCT', 'Product'),
                'UnitPrice' => $this->label('COL_UNIT_PRICE', 'Unit price'),
                'Quantity' => $this->label('COL_QTY', 'Qty'),
                'Total' => $this->label('COL_TOTAL', 'Total'),
            ]);
            $columns->setFieldCasting([
                'UnitPrice' => 'Currency->Nice',
                'Total' => 'Currency->Nice',
            ]);
        }

        $grid = GridField::create('Content', $title, $order->Items(), $config);
        $grid->addExtraClass('ssoa-items');
        $this->replaceInMain($fields, 'Content', $grid);
    }

    /**
     * A compact payment-summary card (subtotal / total / paid / outstanding) rendered from an overridable
     * template, placed next to the Payments grid.
     */
    private function buildPaymentSummary(FieldList $fields): void
    {
        if (!$fields->fieldByName('Root.Main') || !$fields->fieldByName('Root.Main.Content')) {
            return;
        }
        if ($fields->fieldByName('Root.Main.OrderAdminPaymentSummary')) {
            return;
        }

        $html = (string) $this->getOwner()->renderWith('SilverShop\\OrderAdmin\\Includes\\OrderPaymentSummary');
        $fields->insertAfter('Content', LiteralField::create('OrderAdminPaymentSummary', $html));
    }

    /**
     * Replace core's read-only address render ("Addresses" LiteralField) with editable shipping + billing
     * {@link HasOneButtonField}s whose detail form routes saves through {@link OrderAddressItemRequest} for
     * clone-on-write (Q6), so editing a placed order's address never mutates the shared / member-default
     * record.
     */
    private function buildAddressesCard(FieldList $fields): void
    {
        if (!$fields->fieldByName('Root.Main.Addresses')) {
            return;
        }

        $composite = CompositeField::create(
            $this->addressField('ShippingAddress', $this->label('SHIPPING_ADDRESS', 'Shipping address')),
            $this->addressField('BillingAddress', $this->label('BILLING_ADDRESS', 'Billing address'))
        );
        $composite->setName('Addresses');
        $composite->addExtraClass('ssoa-addresses');

        $this->replaceInMain($fields, 'Addresses', $composite);
    }

    private function addressField(string $relation, string $title): HasOneButtonField
    {
        $field = HasOneButtonField::create($this->getOwner(), $relation, $relation, $title);
        $detailForm = $field->getConfig()->getComponentByType(GridFieldDetailForm::class);
        if ($detailForm instanceof GridFieldDetailForm) {
            $detailForm->setItemRequestClass(OrderAddressItemRequest::class);
        }
        $field->addExtraClass('ssoa-address ssoa-address--' . strtolower($relation));

        return $field;
    }

    /**
     * Surface Notes as an always-on, editable field (core only renders it, read-only, when already set).
     * Notes is an existing Order $db field, so no field is added to the model.
     */
    private function buildNotesCard(FieldList $fields): void
    {
        if (!$fields->fieldByName('Root.Main')) {
            return;
        }

        $notes = TextareaField::create('Notes', $this->label('NOTES', 'Admin notes'));
        $notes->setRows(3);
        $notes->addExtraClass('ssoa-notes');

        // core only renders Notes (read-only) when already set; replace it if present, else add it.
        if (!$this->replaceInMain($fields, 'Notes', $notes)) {
            $fields->addFieldToTab('Root.Main', $notes);
        }
    }

    /**
     * Replace a field inside Root.Main by name, preserving its position.
     *
     * {@link FieldList::replaceField()} does not forward its $dataFieldOnly flag when it recurses into a tab,
     * so a `false` there never reaches a nested LiteralField (which has no data) — the core Content /
     * Addresses renders would silently fail to be replaced. Operating on the Main tab's own child list, where
     * the target is a direct child, sidesteps that.
     */
    private function replaceInMain(FieldList $fields, string $name, FormField $replacement): bool
    {
        $main = $fields->fieldByName('Root.Main');
        if (!$main instanceof Tab) {
            return false;
        }

        $children = $main->getChildren();
        if (!$children->fieldByName($name)) {
            return false;
        }

        return $children->replaceField($name, $replacement, false);
    }

    /**
     * Collapse the feature modules' flat top-level tabs into coherent sections. Every move is a no-op when
     * the source tab is absent, so this is safe on any combination of installed modules.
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
     * Derived payment state key: "unpaid" | "partial" | "paid". Refund handling is a later slice (coupled
     * to the refund decision), so this v1 derivation is purely money-based.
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
     * {@link Order::Link()} fatals when the storefront pages it points at are absent (an admin-only install,
     * or a test database), so the relevant page's existence is checked first and any residual failure is
     * swallowed — the link is a convenience, never a reason to break the edit form.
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
