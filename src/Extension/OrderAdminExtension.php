<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use LeKoala\CmsActions\CustomAction;
use SilverShop\Admin\OrdersAdmin;
use SilverShop\CmsUi\Forms\GridLayoutField;
use SilverShop\CmsUi\Forms\PanelField;
use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverShop\HasOneField\GridFieldHasOneButtonRow;
use SilverShop\HasOneField\GridFieldHasOneEditButton;
use SilverShop\HasOneField\HasOneButtonField;
use SilverShop\OrderAdmin\Form\OrderActionsField;
use SilverShop\OrderAdmin\Form\OrderActivityField;
use SilverShop\OrderAdmin\Form\OrderAddressField;
use SilverShop\OrderAdmin\Form\OrderAddressItemRequest;
use SilverShop\OrderAdmin\Form\OrderCheckoutNoteField;
use SilverShop\OrderAdmin\Form\OrderCustomerField;
use SilverShop\OrderAdmin\Form\OrderDocumentsField;
use SilverShop\OrderAdmin\Form\OrderFulfilmentField;
use SilverShop\OrderAdmin\Form\OrderLineItemsField;
use SilverShop\OrderAdmin\Form\OrderPaymentsField;
use SilverShop\OrderAdmin\Form\OrderPinnedNoteField;
use SilverShop\OrderAdmin\Form\OrderStatusStepperField;
use SilverShop\OrderAdmin\Form\GridField\OrderPaymentActions;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordViewer;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Forms\GridField\GridFieldDetailForm;
use SilverShop\OrderAdmin\Security\OrderAdminPermissionProvider;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CheckoutPage;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use Psr\Log\LoggerInterface;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Omnipay\Service\ServiceFactory;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use Throwable;

/**
 * Rebuilds the SilverShop order edit screen's `Root.Main` into the approved **cms-ui native-blend**
 * layout (design file `work/order-admin-design/order-main-cmsui-v4.html`, mapped in `MAPPING-cmsui.md`):
 * one full-width {@link GridLayoutField} (a 2fr/1fr split) of two independent rails of
 * {@link PanelField} cards — info summary, status stepper, line items, payments, addresses, fulfilment
 * and activity on the left; customer, pinned notes, order actions and documents on the right — each
 * card's body a {@link LiteralField} that reproduces the corresponding design section.
 *
 * ## Phase 1 — pixel-faithful STATIC scaffold (this build)
 *
 * The goal of this slice is purely visual: when loaded in the CMS, the Order edit screen's content area
 * looks like the v4 design, within the stock Silverstripe 6 admin chrome (tabs on top). Panels are
 * either **functional** (render real order data) or **static** (reproduce the design markup for now):
 *
 *  - **Summary header** (info card) — FUNCTIONAL: the reused {@link OrderSummaryHeader} template aligned
 *    to v4, driven by the order's real reference / dates / totals / paid / outstanding and the derived
 *    status / payment / fulfilment badges (see the token + glyph helpers below).
 *  - **Payment summary** (inside the Payments card) — FUNCTIONAL: the reused {@link OrderPaymentSummary}
 *    template aligned to v4, real paid / outstanding figures.
 *  - **Status stepper, line items, payments table, addresses, fulfilment, activity, customer, pinned
 *    notes, order actions, documents** — STATIC: the v4 markup, rendered from a per-section template so
 *    each can later be swapped to its functional form one panel at a time (Phase 2).
 *
 * The already-functional building blocks are PRESERVED, not deleted: the guided status quick-change
 * actions ({@link self::updateCMSActions()} + handlers), the {@link OrderAdminPermissionProvider} gate,
 * the address clone-on-write service / item-request, and the derived display helpers all stay. The
 * feature modules' flat tabs are still re-grouped into Documents / Adjustments ({@link regroupSections()}).
 *
 * It adds no $db and touches a tab/field only when it exists, so it is safe on any combination of
 * installed modules and works on a core-only install. The extension runs AFTER the feature modules
 * (see `_config/config.yml`).
 *
 * @extends Extension<Order>
 */
class OrderAdminExtension extends Extension
{
    /**
     * Status => pill css modifier. Drives the (legacy) status tint; retained for the display helpers.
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
     * Raw order status => cms-ui ss-badge semantic token (success | warning | danger | info | neutral),
     * for the summary-header status badge. Matches the MAPPING-cmsui.md §1 status→token table. Public so
     * the Orders list ({@link OrdersAdminExtension}) badges the status column with the same mapping.
     *
     * @var array<string, string>
     */
    public const STATUS_TOKENS = [
        'Cart' => 'neutral',
        'Unpaid' => 'warning',
        'Paid' => 'success',
        'Processing' => 'info',
        'Sent' => 'success',
        'Complete' => 'neutral',
        'AdminCancelled' => 'danger',
        'MemberCancelled' => 'danger',
    ];

    /**
     * Raw order status => Lucide glyph name (cms-ui `ss-icon-{name}`), the leading state glyph on the
     * summary status badge. Matches the MAPPING-cmsui.md §1 badge-glyph table.
     *
     * @var array<string, string>
     */
    private const STATUS_GLYPHS = [
        'Cart' => 'shopping-cart',
        'Unpaid' => 'clock',
        'Paid' => 'circle-check',
        'Processing' => 'cog',
        'Sent' => 'truck',
        'Complete' => 'check',
        'AdminCancelled' => 'ban',
        'MemberCancelled' => 'ban',
    ];

    /**
     * Small tolerance so floating-point money comparisons don't misreport a fully-paid order as partial.
     */
    private const MONEY_EPSILON = 0.005;

    public function updateCMSFields(FieldList $fields): void
    {
        $order = $this->getOwner();

        // The screen surfaces persisted, computed values, so it is only meaningful once the order exists.
        if (!$order->isInDB()) {
            return;
        }

        // Re-group the feature modules' flat top-level tabs into coherent sections (tabs stay on top).
        $this->regroupSections($fields);

        // Rebuild Root.Main as the v4 cms-ui scaffold.
        $this->buildMainScaffold($fields);

        // The Payments management tab: the real omnipay Payments grid with refund / capture / void row actions
        // (the read-only Payments panel in Root.Main links here). Refunds run through the omnipay flow, never
        // the read-only ledger.
        $this->buildPaymentsTab($fields);

        // Dev-only: the frozen v4 design in its own tab, for side-by-side visual comparison while panels
        // are converted from static to live (Phase 2). Never emitted outside dev.
        $this->buildMockupTab($fields);
    }

    /**
     * Register every order-admin write action so cms-actions' doCustomAction router authorises them
     * (findAction() scans getCMSActions() and recurses into composites). NONE are shown in the stock south
     * action bar: they are all rendered as real buttons INSIDE the panels — the guided status transitions +
     * manual override + Cancel in the Order-actions panel, add-note + pin in the Activity panel — and
     * order-admin.js submits those `.oa-submit` buttons (see [[cms-actions-in-panel-write-action]]). The holder
     * is display:none'd (`.oa-registered-action`). Permission-gated, so every in-panel action vanishes for a
     * member without manage rights (the panels themselves also check {@link self::canManageOrders()}).
     */
    public function updateCMSActions(FieldList $actions): void
    {
        $order = $this->getOwner();
        if (!$order->isInDB() || !$this->canManageOrders()) {
            return;
        }

        $methods = [
            'doOrderAdminMarkPaid',
            'doOrderAdminMarkProcessing',
            'doOrderAdminMarkSent',
            'doOrderAdminSetStatus',
            'doOrderAdminCancel',
            'doOrderAdminAddNote',
            'doOrderAdminTogglePin',
        ];
        $holder = CompositeField::create();
        foreach ($methods as $method) {
            $holder->push($this->statusAction($method, $method, 'cog'));
        }
        $holder->setName('OrderAdminInPanelActions');
        $holder->addExtraClass('oa-registered-action');
        $actions->push($holder);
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
        $order = $this->getOwner();
        if ($this->canManageOrders() && (string) $order->Status === 'Unpaid') {
            $problem = $this->captureManualPayments();
            if ($problem !== null) {
                return $problem;
            }
            $fresh = Order::get()->byID($order->ID);
            if ($fresh && (string) $fresh->Status !== 'Unpaid') {
                // The payment is complete now, and core marked the order paid itself (with what follows a payment, such as
                // an invoice that is made at payment).
                $order->setField('Status', $fresh->Status);
                $this->logAdminStatusNote('Unpaid', (string) $fresh->Status);

                return _t(self::class . '.MARKED', 'Order marked as “{status}”.', ['status' => $fresh->getStatusI18N()]);
            }
        }

        return $this->guardedTransition(['Unpaid'], 'Paid', null);
    }

    /**
     * Marking an order paid says the money is there. A manual payment of the order (a bank transfer, paying on pickup) that is
     * authorised but not captured is then captured, as its own Capture in the payments would: the payment is complete, core
     * marks the order paid, and what follows a payment happens (silvershop-suite/invoicing makes its invoice). Payments of online
     * gateways are left alone: capturing those moves money.
     *
     * @return ?string what went wrong, when a payment could not be captured
     */
    private function captureManualPayments(): ?string
    {
        foreach ($this->getOwner()->Payments()->filter('Status', 'Authorized') as $payment) {
            if (!GatewayInfo::isManual((string) $payment->Gateway) || !$payment->canCapture()) {
                continue;
            }
            $caught = null;
            try {
                ServiceFactory::create()->getService($payment, ServiceFactory::INTENT_CAPTURE)->initiate();
            } catch (Throwable $e) {
                // The payment may be captured before something after it failed (an email): its status says.
                $caught = $e;
            }
            $payment = Payment::get()->byID($payment->ID) ?: $payment;
            if ((string) $payment->Status === 'Captured') {
                if ($caught) {
                    Injector::inst()->get(LoggerInterface::class)->warning(
                        sprintf('Order admin, order %d: the payment is captured, a step after it failed', $payment->OrderID),
                        ['exception' => $caught]
                    );
                }
                continue;
            }

            return _t(
                self::class . '.CAPTURE_FAILED',
                'The payment could not be registered as received, so the order is not marked paid: {error}',
                ['error' => $caught ? $caught->getMessage() : (string) $payment->Status]
            );
        }

        return null;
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
     * Manual status override from the Order-actions panel (action_doCustomAction[doOrderAdminSetStatus]): the
     * raw escape hatch. Unlike the guided transitions it is not forward-only, but it is still validated against
     * the curated {@link OrderActionsField::MANUAL_STATUSES} set, permission-gated, and records a private note.
     * The note is private; core and other modules send their usual emails for the new status (the receipt at Paid).
     *
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminSetStatus($data = null, $form = null, $controller = null): string
    {
        $order = $this->getOwner();
        if (!$this->canManageOrders()) {
            return $this->label('DENIED', 'You do not have permission to change this order\'s status.');
        }

        $new = (string) (is_array($data) ? ($data['OrderAdminManualStatus'] ?? '') : '');
        if (!in_array($new, OrderActionsField::MANUAL_STATUSES, true)) {
            return $this->label('STATUS_INVALID', 'That is not a status you can set here.');
        }

        $from = (string) $order->Status;
        if ($new === $from) {
            return _t(
                self::class . '.STATUS_UNCHANGED',
                'The order is already “{status}”.',
                ['status' => $order->getStatusI18N()]
            );
        }

        // Through core's setStatus() funnel (not setField), so a state machine such as silvershop-suite/order-workflow
        // can veto the change in strict mode and the audit trail records the transition.
        $order->setStatus($new);
        if ((string) $order->Status !== $new) {
            return $this->vetoedMessage($from, $new);
        }
        $order->write();
        $this->logAdminStatusNote($from, $new);

        return _t(
            self::class . '.STATUS_SET',
            'Status set to “{status}”.',
            ['status' => $order->getStatusI18N()]
        );
    }

    /* =====================================================================
     * Activity-panel in-panel actions (posted from the Activity feed through
     * cms-actions' doCustomAction router; each re-checks the permission).
     * ===================================================================== */

    /**
     * Add a timeline note from the Activity composer (action_doCustomAction[doOrderAdminAddNote]); the text +
     * visibility come from the composer inputs (OrderAdminNewNote / OrderAdminNoteVisible). Writes an
     * {@link OrderStatusLog} authored by the current member; the form re-renders with the new entry.
     *
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminAddNote($data = null, $form = null, $controller = null): string
    {
        $order = $this->getOwner();
        if (!$this->canManageOrders()) {
            return $this->label('DENIED', 'You do not have permission to change this order\'s status.');
        }
        if (!$order->isInDB()) {
            return $this->label('NOTE_NO_ORDER', 'Save the order before adding a note.');
        }

        $text = trim((string) (is_array($data) ? ($data['OrderAdminNewNote'] ?? '') : ''));
        if ($text === '') {
            return $this->label('NOTE_EMPTY', 'Type a note before adding it.');
        }

        $visible = (string) (is_array($data) ? ($data['OrderAdminNoteVisible'] ?? 'private') : 'private') === 'customer';
        $member = Security::getCurrentUser();

        $log = OrderStatusLog::create();
        $log->setField('OrderID', $order->ID);
        $log->setField('Title', $visible
            ? $this->label('NOTE_TITLE_CUSTOMER', 'Customer note')
            : $this->label('NOTE_TITLE_PRIVATE', 'Private note'));
        $log->setField('Note', $text);
        $log->setField('VisibleToCustomer', $visible);
        $log->setField('SentToCustomer', false);
        $log->setField('Pinned', false);
        if ($member) {
            $log->setField('AuthorID', $member->ID);
        }
        $log->write();

        return $this->label('NOTE_ADDED', 'Note added to the order activity.');
    }

    /**
     * Toggle the pinned flag on one of this order's {@link OrderStatusLog} entries, from the Activity feed's
     * per-entry pin button. The target log id rides in the hidden `OrderAdminPinId` field (order-admin.js sets
     * it on click) because the admin's submit does not reliably pass a button's own value attribute.
     * Permission-gated and ownership-checked; the form re-renders with the entry re-sorted.
     *
     * @param array<string, mixed>|null $data
     */
    public function doOrderAdminTogglePin($data = null, $form = null, $controller = null): string
    {
        $order = $this->getOwner();
        if (!$this->canManageOrders()) {
            return $this->label('DENIED', 'You do not have permission to change this order\'s status.');
        }

        $id = (int) (is_array($data) ? ($data['OrderAdminPinId'] ?? 0) : 0);
        $log = $id > 0 ? OrderStatusLog::get()->byID($id) : null;
        if (!$log || (int) $log->OrderID !== (int) $order->ID) {
            return $this->label('PIN_NOT_FOUND', 'That activity entry could not be found on this order.');
        }

        $log->setField('Pinned', !$log->Pinned);
        $log->write();

        return $log->Pinned
            ? $this->label('PINNED', 'Note pinned to the top.')
            : $this->label('UNPINNED', 'Note unpinned.');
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

        $order->setStatus($to);
        if ((string) $order->Status !== $to) {
            return $this->vetoedMessage($from, $to);
        }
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
     * Root.Main — the v4 cms-ui scaffold.
     * ===================================================================== */

    /**
     * Replace core's scaffolded Root.Main fields with the v4 cms-ui layout.
     */
    private function buildMainScaffold(FieldList $fields): void
    {
        $main = $fields->fieldByName('Root.Main');
        if (!$main instanceof Tab) {
            return;
        }
        // Idempotent: never build the scaffold twice.
        if ($main->fieldByName('OrderAdminMain')) {
            return;
        }

        // Core relocates the omnipay Payments grid AFTER updateCMSFields via insertAfter('Content', …).
        // This scaffold removes core's 'Content' field, which would strand that grid at the form root
        // (FieldList::insertAfter appends when its anchor is missing). The extension runs after the
        // Payable extension (config After: #silvershop-extensions), so the grid + its tab exist now;
        // drop them so the relocation is a clean no-op. The real Payments grid returns in Phase 2.
        $fields->removeByName('Payments');

        // Clear core's scaffolded Main fields (Status / Customer / Addresses / Content / Notes).
        foreach ($main->getChildren()->toArray() as $child) {
            $main->removeByName($child->getName());
        }

        $main->push($this->buildMainGrid());
    }

    /**
     * Build the "Payments" tab: the order's real omnipay {@link Payment} records in a grid whose rows carry
     * the permission-gated Refund / Capture / Void actions ({@link OrderPaymentActions}). This is where a
     * refund is actually processed (via the omnipay ServiceFactory) — the read-only Payments panel in
     * Root.Main only links here. The grid is deliberately NOT named "Payments" so core's post-`updateCMSFields`
     * relocation of a `Root.Payments.Payments` field (into Root.Main) leaves it alone.
     */
    private function buildPaymentsTab(FieldList $fields): void
    {
        $order = $this->getOwner();

        // A standard read-only record grid (header, columns, pagination, a read-only detail view) plus the
        // permission-gated Refund / Capture / Void row actions. Payments are never created or deleted here.
        $config = GridFieldConfig_RecordViewer::create();
        $config->addComponent(OrderPaymentActions::create());

        $grid = GridField::create(
            'OrderPaymentManagement',
            $this->label('TAB_PAYMENTS', 'Payments'),
            $order->Payments(),
            $config
        );

        $columns = $grid->getConfig()->getComponentByType(GridFieldDataColumns::class);
        if ($columns instanceof GridFieldDataColumns) {
            $columns->setDisplayFields([
                'GatewayTitle' => $this->label('PAY_COL_GATEWAY', 'Gateway'),
                'Identifier' => $this->label('PAY_COL_REFERENCE', 'Reference'),
                'Status' => $this->label('PAY_COL_STATUS', 'Status'),
                'Money.Nice' => $this->label('PAY_COL_AMOUNT', 'Amount'),
                'Created.Nice' => $this->label('PAY_COL_DATE', 'Date'),
            ]);
            // Show the status as the localised label (same OrderPaymentsField.STATUS_* keys as the panel badge)
            // instead of the raw omnipay enum, so "Captured" reads "Geïncasseerd" etc.
            $columns->setFieldFormatting([
                'Status' => static fn ($value, $item): string => OrderPaymentsField::statusLabel((string) $value),
            ]);
        }

        $fields->addFieldToTab('Root.Payments', $grid);
        $tab = $fields->fieldByName('Root.Payments');
        if ($tab instanceof Tab) {
            $tab->setTitle($this->label('TAB_PAYMENTS', 'Payments'));
        }
    }

    /**
     * The whole screen: one full-width 2fr/1fr GridLayoutField of two independent rails.
     */
    private function buildMainGrid(bool $mockup = false): GridLayoutField
    {
        $left = GridLayoutField::create('OrderAdminLeft', [
            // FUNCTIONAL: real reference / dates / totals / paid / outstanding + derived status badges.
            $this->panel('OrderAdminSummary', 'OrderSummaryHeader', '', true, $mockup),
            // Converted one panel at a time (Phase 2). LIVE: self-rendering components.
            $this->stepperPanel($mockup),
            $this->lineItemsPanel($mockup),
            $this->paymentsPanel($mockup),
            $this->buildAddressRow($mockup),
            $this->fulfilmentPanel($mockup),
            $this->activityPanel($mockup),
        ])->setSeparator(false)->setColumns([
            'OrderAdminSummary' => ['xs' => 12],
            'OrderAdminStepper' => ['xs' => 12],
            'OrderAdminLineItems' => ['xs' => 12],
            'OrderAdminPayments' => ['xs' => 12],
            'OrderAdminAddresses' => ['xs' => 12],
            'OrderAdminFulfilment' => ['xs' => 12],
            'OrderAdminActivity' => ['xs' => 12],
        ]);

        // The right rail is a single full-width column; its children (including the per-note pinned panels,
        // whose names are dynamic) collect their span as they are added.
        $rightChildren = [$this->customerPanel($mockup)];
        $rightColumns = ['OrderAdminCustomer' => ['xs' => 12]];

        // The checkout note only appears when the customer actually left one (always in the frozen Mockup).
        if ($mockup || trim((string) $this->getOwner()->Notes) !== '') {
            $rightChildren[] = $this->checkoutNotePanel($mockup);
            $rightColumns['OrderAdminCheckoutNote'] = ['xs' => 12];
        }
        // Each pinned status-log entry gets its OWN callout panel (the frozen Mockup keeps its single static one).
        if ($mockup) {
            $rightChildren[] = $this->panel('OrderAdminPinnedNote', 'OrderPinnedNote', 'oa-note', false, true);
            $rightColumns['OrderAdminPinnedNote'] = ['xs' => 12];
        } else {
            foreach ($this->pinnedLogs() as $log) {
                /** @var OrderStatusLog $log */
                $panel = $this->pinnedNotePanelFor($log);
                $rightChildren[] = $panel;
                $rightColumns[$panel->getName()] = ['xs' => 12];
            }
        }
        // The Order-actions panel is action-only, so it is shown to managers (always in the frozen Mockup).
        if ($mockup || $this->canManageOrders()) {
            $rightChildren[] = $this->actionsPanel($mockup);
            $rightColumns['OrderAdminActions'] = ['xs' => 12];
        }
        $rightChildren[] = $this->documentsPanel($mockup);
        $rightColumns['OrderAdminDocuments'] = ['xs' => 12];

        $right = GridLayoutField::create('OrderAdminRight', $rightChildren)
            ->setSeparator(false)
            ->setColumns($rightColumns);

        // 2fr/1fr via the 12-col model (col-8 / col-4). `.order-admin` scopes the design CSS; on the live
        // grid the dev-only `oa-dev` flag turns on the per-panel conversion markers (the `.oa-done` pill),
        // while the frozen Mockup grid is tagged `oa-mockup` and shows none.
        $wrapperClass = $mockup
            ? 'order-admin oa-mockup'
            : 'order-admin' . (Director::isDev() ? ' oa-dev' : '');

        return GridLayoutField::create('OrderAdminMain', [$left, $right])
            ->enableFullWidth()
            ->setSeparator(false)
            ->addExtraClass($wrapperClass)
            ->setColumns(['OrderAdminLeft' => ['xs' => 8], 'OrderAdminRight' => ['xs' => 4]]);
    }

    /**
     * The side-by-side Shipping | Billing address row (nested 2-col grid, equal height), above Fulfilment.
     */
    private function buildAddressRow(bool $mockup = false): GridLayoutField
    {
        return GridLayoutField::create('OrderAdminAddresses', [
            $this->addressPanel('OrderAdminShippingAddress', 'OrderShippingAddress', 'Shipping', $mockup),
            $this->addressPanel('OrderAdminBillingAddress', 'OrderBillingAddress', 'Billing', $mockup),
        ])->setSeparator(false)->setEqualHeight()->setColumns([
            'OrderAdminShippingAddress' => ['xs' => 6],
            'OrderAdminBillingAddress' => ['xs' => 6],
        ]);
    }

    /**
     * Dev-only comparison aid: add a `Mockup` tab that renders a FROZEN snapshot of the order screen (the
     * `Mockup\` template copies taken at the start of Phase 2), through the exact same cms-ui panels, CSS and
     * icon webfont as the live Main tab, so switching Main <-> Mockup is a true pixel A/B. As each panel is
     * converted to live data on the Main tab its frozen copy stays put, so the Mockup tab keeps showing the
     * original design to compare against. Shown only in dev, and ships nothing to a client CMS. Remove this
     * method (and the `templates/SilverShop/OrderAdmin/Mockup/` copies) once every panel is live.
     *
     * The frozen grid is rendered to HTML and dropped in as a {@link LiteralField} (its fields are never
     * added to the form), and its id / name / for attributes are stripped so the inert copy cannot collide
     * with the real grid's element ids or post phantom form values.
     */
    private function buildMockupTab(FieldList $fields): void
    {
        if (!Director::isDev()) {
            return;
        }

        $html = (string) $this->buildMainGrid(true)->FieldHolder();
        $html = preg_replace('/\s(?:id|name|for)="[^"]*"/i', '', $html) ?? $html;

        $fields->addFieldToTab('Root.Mockup', LiteralField::create('OrderAdminMockup', $html));

        $tab = $fields->fieldByName('Root.Mockup');
        if ($tab instanceof Tab) {
            $tab->setTitle($this->label('TAB_MOCKUP', 'Mockup'));
        }
    }

    /**
     * Build one section card: a cms-ui {@link PanelField} (the `.ss-panel` card shell) whose flush body is
     * a {@link LiteralField} rendering the section template (its own `.ss-panel__head` + body markup, so a
     * panel can later be swapped to its functional form independently). An optional extra class carries the
     * pinned-note callout variants.
     *
     * $done marks a panel whose body has been converted from the static port to live order data; it adds
     * the `oa-done` hook that the dev-only `.oa-done` pill keys off (a tracking aid while Phase 2 is in
     * progress, see the CSS). Flip it to true for each panel as it is taken live.
     *
     * $mockup renders the FROZEN snapshot of the template (the `Mockup\` namespace copy taken at the start
     * of Phase 2) in place of the live `Includes\` one, for the dev Mockup comparison tab; the done pill is
     * never drawn there (the mockup is the static reference, not the work surface).
     */
    private function panel(string $name, string $template, string $extraClass = '', bool $done = false, bool $mockup = false): PanelField
    {
        $namespace = $mockup ? 'Mockup' : 'Includes';
        $html = (string) $this->getOwner()->renderWith('SilverShop\\OrderAdmin\\' . $namespace . '\\' . $template);

        // Distinct child name: PanelField already names its body composite "{name}Body".
        $panel = PanelField::create($name, [LiteralField::create($name . 'Content', $html)])->setFlush();

        $classes = trim($extraClass . ($done && !$mockup ? ' oa-done' : ''));
        if ($classes !== '') {
            $panel->addExtraClass($classes);
        }

        return $panel;
    }

    /**
     * Build a section card around a ready-made {@link FormField} body (a converted, self-rendering panel
     * component), rather than a template string. $done adds the dev-only `.oa-done` live-marker.
     */
    private function panelField(string $name, FormField $body, bool $done = false): PanelField
    {
        $panel = PanelField::create($name, [$body])->setFlush();
        if ($done) {
            $panel->addExtraClass('oa-done');
        }

        return $panel;
    }

    /**
     * The status-stepper card. LIVE it is the {@link OrderStatusStepperField} component (real status +
     * lifecycle dates); in the frozen Mockup grid it stays the static `Mockup/OrderStatusStepper` template,
     * so the dev A/B keeps comparing the live render against the approved static design.
     */
    private function stepperPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminStepper', 'OrderStatusStepper', '', false, true);
        }

        return $this->panelField(
            'OrderAdminStepper',
            OrderStatusStepperField::create('OrderAdminStepperBody', $this->getOwner()),
            true
        );
    }

    /**
     * The line-items card. LIVE it is the {@link OrderLineItemsField} component (real items + modifiers +
     * totals); in the frozen Mockup grid it stays the static `Mockup/OrderLineItems` template.
     */
    private function lineItemsPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminLineItems', 'OrderLineItems', '', false, true);
        }

        return $this->panelField(
            'OrderAdminLineItems',
            OrderLineItemsField::create('OrderAdminLineItemsBody', $this->getOwner()),
            true
        );
    }

    /**
     * The payments card. LIVE it is the {@link OrderPaymentsField} component (real Payments() rows + status
     * badges + the functional summary strip); in the frozen Mockup grid it stays the static `Mockup/OrderPayments`
     * template.
     */
    private function paymentsPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminPayments', 'OrderPayments', '', false, true);
        }

        return $this->panelField(
            'OrderAdminPayments',
            OrderPaymentsField::create('OrderAdminPaymentsBody', $this->getOwner()),
            true
        );
    }

    /**
     * The customer card. LIVE it is the {@link OrderCustomerField} component (real member / email / phone +
     * stats); in the frozen Mockup grid it stays the static `Mockup/OrderCustomer` template.
     */
    private function customerPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminCustomer', 'OrderCustomer', '', false, true);
        }

        return $this->panelField(
            'OrderAdminCustomer',
            OrderCustomerField::create('OrderAdminCustomerBody', $this->getOwner()),
            true
        );
    }

    /**
     * The checkout-note callout. LIVE it is the {@link OrderCheckoutNoteField} component (the customer's own
     * `Order.Notes` remark); in the frozen Mockup grid it stays the static `Mockup/OrderCheckoutNote`.
     */
    private function checkoutNotePanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminCheckoutNote', 'OrderCheckoutNote', 'oa-note oa-note--sticky', false, true);
        }

        $panel = $this->panelField(
            'OrderAdminCheckoutNote',
            OrderCheckoutNoteField::create('OrderAdminCheckoutNoteBody', $this->getOwner()),
            true
        );
        $panel->addExtraClass('oa-note oa-note--sticky');

        return $panel;
    }

    /**
     * The fulfilment panel. LIVE it is the {@link OrderFulfilmentField} component (real Printed / Dispatched +
     * shipping-labels state); in the frozen Mockup grid it stays the static `Mockup/OrderFulfilment`.
     */
    private function fulfilmentPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminFulfilment', 'OrderFulfilment', '', false, true);
        }

        return $this->panelField(
            'OrderAdminFulfilment',
            OrderFulfilmentField::create('OrderAdminFulfilmentBody', $this->getOwner()),
            true
        );
    }

    /**
     * The order's pinned status-log entries, newest first — each is rendered in its own callout panel. Empty
     * for an unsaved order (OrderID 0 matches nothing).
     *
     * @return DataList
     */
    private function pinnedLogs(): DataList
    {
        return OrderStatusLog::get()
            ->filter(['OrderID' => (int) $this->getOwner()->ID, 'Pinned' => true])
            ->sort('"Created" DESC, "ID" DESC');
    }

    /**
     * One pinned-note callout panel for a single pinned status-log entry (live), uniquely named by the log id
     * so each pinned note stands as its own panel. Mockup keeps the single static `Mockup/OrderPinnedNote`.
     */
    private function pinnedNotePanelFor(OrderStatusLog $log): PanelField
    {
        $panel = $this->panelField(
            'OrderAdminPinnedNote' . (int) $log->ID,
            OrderPinnedNoteField::create('OrderAdminPinnedNoteBody' . (int) $log->ID, $log),
            true
        );
        $panel->addExtraClass('oa-note');

        return $panel;
    }

    /**
     * The Order-actions panel. LIVE it is the {@link OrderActionsField} component (guided status transitions +
     * manual override + module/refund links + cancel); in the frozen Mockup grid it stays the static
     * `Mockup/OrderActions`.
     */
    private function actionsPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminActions', 'OrderActions', '', false, true);
        }

        return $this->panelField(
            'OrderAdminActions',
            OrderActionsField::create('OrderAdminActionsBody', $this->getOwner()),
            true
        );
    }

    /**
     * The activity panel. LIVE it is the {@link OrderActivityField} component (the order's real OrderStatusLog
     * feed + note composer + per-entry pin); in the frozen Mockup grid it stays the static `Mockup/OrderActivity`.
     */
    private function activityPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminActivity', 'OrderActivity', '', false, true);
        }

        return $this->panelField(
            'OrderAdminActivity',
            OrderActivityField::create('OrderAdminActivityBody', $this->getOwner()),
            true
        );
    }

    /**
     * The documents panel. LIVE it is the {@link OrderDocumentsField} component (real invoices / credit memos /
     * shipping labels); in the frozen Mockup grid it stays the static `Mockup/OrderDocuments`.
     */
    private function documentsPanel(bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel('OrderAdminDocuments', 'OrderDocuments', '', false, true);
        }

        return $this->panelField(
            'OrderAdminDocuments',
            OrderDocumentsField::create('OrderAdminDocumentsBody', $this->getOwner()),
            true
        );
    }

    /**
     * A shipping or billing address card ($which = 'Shipping' | 'Billing'). LIVE it is the reusable
     * {@link OrderAddressField} component; in the frozen Mockup grid it stays the static template.
     */
    private function addressPanel(string $name, string $template, string $which, bool $mockup): PanelField
    {
        if ($mockup) {
            return $this->panel($name, $template, '', false, true);
        }

        $address = OrderAddressField::create($name . 'Body', $this->getOwner(), $which);

        // The PanelField owns the head: icon + title on the left, the Edit action on the right. The address
        // field renders only the body. (Not flush: the address text wants the normal body padding.)
        $panel = PanelField::create($name, $address->getHeading(), [$address])
            ->setIcon($address->getGlyph())
            ->addExtraClass('oa-done');

        // The clone-on-write edit control (a routed HasOneButtonField, or null when read-only) goes into the
        // panel's reusable head actions slot: PanelHeaderField holds it as a real child (so the detail-form
        // route resolves) and the head's flexbox right-aligns + vertically centres it.
        $edit = $this->addressEditField($name, $which);
        if ($edit !== null) {
            $panel->setActionsField($edit);
        }

        return $panel;
    }

    /**
     * The clone-on-write edit control for an address, as a minimal {@link HasOneButtonField} (just the Edit
     * button + its detail form, routed through {@link OrderAddressItemRequest}), or null when the user cannot
     * manage orders or there is no address yet. Correcting a placed order's shared / member-default address
     * snapshots it into a fresh order-owned record (see {@link AddressCloneService}); a cart edits in place.
     */
    private function addressEditField(string $name, string $which): ?HasOneButtonField
    {
        // $which is the short form ('Shipping' / 'Billing'); the has_one relation + id are the full name.
        $relation = $which . 'Address';

        $order = $this->getOwner();
        if (!$order->isInDB() || !$this->canManageOrders() || (int) $order->getField($relation . 'ID') <= 0) {
            return null;
        }

        $detailForm = GridFieldDetailForm::create();
        $detailForm->setItemRequestClass(OrderAddressItemRequest::class);

        $config = GridFieldConfig::create()
            ->addComponent(GridFieldHasOneButtonRow::create())
            ->addComponent($detailForm)
            ->addComponent(
                GridFieldHasOneEditButton::create('buttons-before-right')
                    ->setButtonName(_t(OrderAddressField::class . '.EDIT', 'Edit'))
            );

        $field = HasOneButtonField::create($order, $relation, $name . 'Edit', '', $config, false);
        $field->addExtraClass('oa-address-edit');

        return $field;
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
     * cms-ui ss-badge token for the current order status (summary status badge).
     */
    public function OrderAdminStatusToken(): string
    {
        return self::STATUS_TOKENS[(string) $this->getOwner()->Status] ?? 'neutral';
    }

    /**
     * Lucide glyph name for the current order status (leading glyph on the summary status badge).
     */
    public function OrderAdminStatusGlyph(): string
    {
        return self::STATUS_GLYPHS[(string) $this->getOwner()->Status] ?? 'shopping-cart';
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
     * Captured-paid as a 0–100 integer percentage of the order total, for the payment-summary progress
     * bar. A zero-total order reads as fully paid.
     */
    public function OrderAdminPaidPercent(): int
    {
        $order = $this->getOwner();

        $total = (float) $order->Total();
        if ($total <= self::MONEY_EPSILON) {
            return 100;
        }

        $paid = $total - (float) $order->TotalOutstanding(false);
        $percent = (int) round(($paid / $total) * 100);

        return max(0, min(100, $percent));
    }

    /**
     * cms-ui ss-badge token for the derived payment state (summary payment badge).
     */
    public function OrderAdminPaymentToken(): string
    {
        return match ($this->OrderAdminPaymentState()) {
            'paid' => 'success',
            'partial' => 'warning',
            default => 'danger',
        };
    }

    /**
     * Lucide glyph name for the derived payment state (leading glyph on the summary payment badge).
     */
    public function OrderAdminPaymentGlyph(): string
    {
        return match ($this->OrderAdminPaymentState()) {
            'paid' => 'credit-card',
            'partial' => 'clock',
            default => 'triangle-alert',
        };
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
     * cms-ui ss-badge token for the derived fulfilment state (summary fulfilment badge).
     */
    public function OrderAdminFulfilmentToken(): string
    {
        return match ($this->OrderAdminFulfilmentState()) {
            'dispatched' => 'success',
            'printed' => 'info',
            default => 'neutral',
        };
    }

    /**
     * Lucide glyph name for the derived fulfilment state (leading glyph on the summary fulfilment badge).
     */
    public function OrderAdminFulfilmentGlyph(): string
    {
        return match ($this->OrderAdminFulfilmentState()) {
            'dispatched' => 'truck',
            'printed' => 'printer',
            default => 'package',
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
    /**
     * The message when an order workflow (silvershop-suite/order-workflow, strict mode) refused a status change.
     */
    private function vetoedMessage(string $from, string $to): string
    {
        return _t(self::class . '.STATUS_VETOED', 'The order workflow does not allow changing “{from}” to “{to}”.', [
            'from' => $this->statusLabel($from),
            'to' => $this->statusLabel($to),
        ]);
    }

    private function statusLabel(string $status): string
    {
        return _t('SilverShop\\Model\\Order.STATUS_' . strtoupper($status), $status);
    }

    private function label(string $key, string $default): string
    {
        return _t(self::class . '.' . $key, $default);
    }
}
