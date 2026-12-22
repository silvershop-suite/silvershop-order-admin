<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Extension\OrderAdminExtension;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The Order-actions panel (right rail), as a self-rendering {@link FormField} component (same pattern as
 * {@link OrderActivityField}). It gathers the order's actions into one card:
 *  - the state-aware guided status transitions (the real `doOrderAdminMark*` handlers, moved here off the stock
 *    south action-bar) as submit buttons that route through cms-actions' doCustomAction router;
 *  - a manual status override (`doOrderAdminSetStatus`) — the raw escape hatch;
 *  - module-guarded links to where the document / refund flows actually live (the Documents + Payments tabs);
 *  - Cancel order.
 *
 * All the write actions are registered (hidden) in {@link OrderAdminExtension::updateCMSActions()} so the router
 * authorises them; see [[cms-actions-in-panel-write-action]]. The panel is permission-gated at the call site.
 */
class OrderActionsField extends FormField
{
    /**
     * Statuses offered by the manual override (the raw escape hatch) — curated to the admin-meaningful set
     * (Cart / MemberCancelled / Query are deliberately excluded). doOrderAdminSetStatus validates against this.
     *
     * @var list<string>
     */
    public const MANUAL_STATUSES = ['Unpaid', 'Paid', 'Processing', 'Sent', 'Complete', 'AdminCancelled'];

    /**
     * Forward guided transitions available per current status (first = the primary next step). Mirrors the
     * precondition logic of {@link OrderAdminExtension::updateCMSActions()}.
     *
     * @var array<string, list<array{action: string, key: string, default: string, glyph: string}>>
     */
    private const FLOW = [
        'Unpaid' => [
            ['action' => 'doOrderAdminMarkPaid', 'key' => 'ACTION_MARK_PAID', 'default' => 'Mark as paid', 'glyph' => 'check'],
            ['action' => 'doOrderAdminMarkProcessing', 'key' => 'ACTION_MARK_PROCESSING', 'default' => 'Mark as processing', 'glyph' => 'cog'],
        ],
        'Paid' => [
            ['action' => 'doOrderAdminMarkProcessing', 'key' => 'ACTION_MARK_PROCESSING', 'default' => 'Mark as processing', 'glyph' => 'cog'],
            ['action' => 'doOrderAdminMarkSent', 'key' => 'ACTION_MARK_SENT', 'default' => 'Mark as sent', 'glyph' => 'truck'],
        ],
        'Processing' => [
            ['action' => 'doOrderAdminMarkSent', 'key' => 'ACTION_MARK_SENT', 'default' => 'Mark as sent', 'glyph' => 'truck'],
        ],
    ];

    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_STRUCTURAL;

    private Order $order;

    public function __construct(string $name, Order $order)
    {
        $this->order = $order;
        parent::__construct($name);
    }

    public function Field($properties = [])
    {
        return $this->renderWith($this->getTemplates());
    }

    public function FieldHolder($properties = [])
    {
        return $this->Field($properties);
    }

    public function isReadonly()
    {
        return true;
    }

    public function getHasPrimaryActions(): bool
    {
        return $this->getPrimaryActions()->exists();
    }

    /**
     * The guided forward transitions available for the current status (first is the primary next step).
     *
     * @return ArrayList<ArrayData>
     */
    public function getPrimaryActions(): ArrayList
    {
        $rows = ArrayList::create();
        $flow = self::FLOW[(string) $this->order->Status] ?? [];

        $first = true;
        foreach ($flow as $step) {
            $rows->push(ArrayData::create([
                'ActionName' => $step['action'],
                'Title' => _t(OrderAdminExtension::class . '.' . $step['key'], $step['default']),
                'Glyph' => $step['glyph'],
                'Primary' => $first,
            ]));
            $first = false;
        }

        return $rows;
    }

    public function getHasDocumentLinks(): bool
    {
        return $this->getDocumentLinks()->exists();
    }

    /**
     * Module-guarded document link rows pointing at where each create flow lives (the Documents tab's own
     * GridField add-new). Each row only appears when its module relation is present.
     *
     * @return ArrayList<ArrayData>
     */
    public function getDocumentLinks(): ArrayList
    {
        $rows = ArrayList::create();

        if ($this->hasRelation('Invoices')) {
            $rows->push($this->linkRow(
                _t(self::class . '.INVOICE', 'Create invoice'),
                _t(self::class . '.INVOICE_SUB', 'in the Documents tab'),
                'file-text',
                'Documents_set'
            ));
        }
        // A pickup order (click-and-collect) is collected at a store: no shipping label.
        $pickup = $this->order->hasMethod('IsPickup') && (bool) $this->order->IsPickup();
        if ($this->hasRelation('ShippingLabels') && !$pickup) {
            $rows->push($this->linkRow(
                _t(self::class . '.LABEL', 'Create shipping label'),
                _t(self::class . '.LABEL_SUB', 'in the Documents tab'),
                'truck',
                'Documents_set'
            ));
        }

        return $rows;
    }

    /**
     * Options for the manual status override, with the current status pre-selected.
     *
     * @return ArrayList<ArrayData>
     */
    public function getStatusOptions(): ArrayList
    {
        $current = (string) $this->order->Status;
        $rows = ArrayList::create();
        foreach (self::MANUAL_STATUSES as $status) {
            $rows->push(ArrayData::create([
                'Value' => $status,
                'Label' => $status,
                'Selected' => $status === $current,
            ]));
        }

        return $rows;
    }

    /**
     * Whether a cancel action makes sense (not already cancelled / a bare cart).
     */
    public function getCanCancel(): bool
    {
        return !in_array((string) $this->order->Status, ['AdminCancelled', 'MemberCancelled', 'Cart'], true);
    }

    public function getCancelConfirm(): string
    {
        return _t(
            OrderAdminExtension::class . '.CONFIRM_CANCEL',
            'Cancel this order? Its status will be set to “Admin cancelled”.'
        );
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    private function hasRelation(string $relation): bool
    {
        return $this->order->getSchema()->hasManyComponent(get_class($this->order), $relation) !== null;
    }

    private function linkRow(string $title, string $sub, string $glyph, string $tab, bool $danger = false): ArrayData
    {
        return ArrayData::create([
            'Title' => $title,
            'Sub' => $sub,
            'Glyph' => $glyph,
            'Tab' => $tab,
            'Danger' => $danger,
        ]);
    }
}
