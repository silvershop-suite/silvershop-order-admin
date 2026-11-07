<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBMoney;

/**
 * The payments panel body, as a read-only self-rendering {@link FormField} component (same pattern as
 * {@link OrderLineItemsField}): it renders from the template named after its class
 * (`templates/SilverShop/OrderAdmin/Form/OrderPaymentsField.ss`), reproducing the approved design's payments
 * table but driven by the order's real {@link Order::Payments()} records. Each row carries the gateway title,
 * the gateway transaction identifier + date, a status badge (and matching row tint), and the amount; the
 * functional payment-summary strip (Paid · progress · Outstanding) is included below, rendered on the order.
 *
 * Read-only: inline refund / capture row actions (the native omnipay GridField's job) are not reinstated here;
 * the per-row "Refund" link and the head "Ledger" button point at the order's Ledger tab, where payment and
 * refund management lives.
 */
class OrderPaymentsField extends FormField
{
    /** Below this (in the order currency's major unit) a money figure counts as zero. */
    private const MONEY_EPSILON = 0.001;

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

    /**
     * The order, for the summary include's `<% with $Order %>` native accessors.
     */
    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getHasPayments(): bool
    {
        return $this->order->Payments()->exists();
    }

    /**
     * The muted head count, e.g. "1 payment · settled".
     */
    public function getCountLabel(): string
    {
        $count = (int) $this->order->Payments()->count();
        $label = _t(self::class . '.COUNT', '{count} payment|{count} payments', ['count' => $count]);

        $state = match ($this->paymentState()) {
            'paid' => _t(self::class . '.STATE_SETTLED', 'settled'),
            'unpaid' => _t(self::class . '.STATE_UNPAID', 'unpaid'),
            default => _t(self::class . '.STATE_PARTIAL', 'partial'),
        };

        return $label . ' · ' . $state;
    }

    /**
     * The payment rows, each with pre-resolved display values + a cms-ui status token (badge + row tint).
     *
     * @return ArrayList<ArrayData>
     */
    public function getPayments(): ArrayList
    {
        $rows = ArrayList::create();

        foreach ($this->order->Payments() as $payment) {
            $status = (string) $payment->Status;
            $token = $this->badgeToken($status);
            $created = $payment->dbObject('Created');
            $money = $payment->dbObject('Money');

            $rows->push(ArrayData::create([
                'GatewayTitle' => $payment->getGatewayTitle(),
                'Identifier' => (string) $payment->Identifier,
                'CreatedNice' => $created instanceof DBDatetime ? $created->Nice() : '',
                'StatusLabel' => self::statusLabel($status),
                'BadgeToken' => $token,
                'RowClass' => 'ss-grid-row--' . $token,
                'MoneyNice' => $money instanceof DBMoney ? $money->Nice() : '',
                'Refundable' => $status === 'Captured',
            ]));
        }

        return $rows;
    }

    /**
     * A human, localised label for an omnipay payment status (the raw enum value, e.g. "PendingCapture", is kept
     * for the badge token + refundable test; this is only what the admin reads). Omnipay ships its own
     * STATUS_* keys, but its Dutch is machine-garbled ("Prijsmaken", "Verklaring") and it has no CardCreated /
     * PendingCreateCard label, so the suite carries its own clean set in all six locales.
     */
    public static function statusLabel(string $status): string
    {
        $defaults = [
            'Created' => 'Created',
            'PendingAuthorization' => 'Pending authorization',
            'Authorized' => 'Authorized',
            'PendingCreateCard' => 'Saving card',
            'CardCreated' => 'Card saved',
            'PendingPurchase' => 'Pending purchase',
            'PendingCapture' => 'Pending capture',
            'Captured' => 'Captured',
            'PendingRefund' => 'Pending refund',
            'Refunded' => 'Refunded',
            'PendingVoid' => 'Pending void',
            'Void' => 'Void',
        ];

        return _t(
            self::class . '.STATUS_' . strtoupper($status),
            $defaults[$status] ?? $status
        );
    }

    /**
     * cms-ui ss-badge / row-tint token for an omnipay payment status.
     */
    private function badgeToken(string $status): string
    {
        return match ($status) {
            'Captured' => 'success',
            'Authorized', 'CardCreated' => 'info',
            'Refunded' => 'neutral',
            'Void' => 'danger',
            'Created' => 'neutral',
            default => 'warning', // the Pending* interim states
        };
    }

    /**
     * Money-based payment state ("paid" | "partial" | "unpaid"), mirroring OrderAdminExtension's derivation so
     * the component stays self-contained (no call to the extension method on the order).
     */
    private function paymentState(): string
    {
        $total = (float) $this->order->Total();
        if ($total <= self::MONEY_EPSILON) {
            return 'paid';
        }

        // captured-paid = total - outstanding(excluding merely authorized)
        $paid = $total - (float) $this->order->TotalOutstanding(false);
        if ($paid <= self::MONEY_EPSILON) {
            return 'unpaid';
        }
        if ($paid + self::MONEY_EPSILON >= $total) {
            return 'paid';
        }

        return 'partial';
    }
}
