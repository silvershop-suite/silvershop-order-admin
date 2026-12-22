<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Core\Convert;
use SilverStripe\Forms\FormField;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * The fulfilment panel (left rail), as a read-only self-rendering {@link FormField} component (same pattern as
 * {@link OrderPaymentsField}): it shows the order's real fulfilment state — the packing slip (`Order.Printed`),
 * dispatch (`Order.Dispatched`), and, when `silvershop-suite/shipping-labels` is installed, the shipping
 * label(s) + tracking number. It is read-only: creating a label / printing the slip are actions that live in
 * the Order-actions panel, not here.
 */
class OrderFulfilmentField extends FormField
{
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

    public function getIsDispatched(): bool
    {
        return (bool) $this->order->Dispatched;
    }

    public function getDispatchedNice(): string
    {
        return $this->niceDate($this->order->dbObject('Dispatched'));
    }

    public function getIsPrinted(): bool
    {
        return (bool) $this->order->Printed;
    }

    public function getPrintedNice(): string
    {
        return $this->niceDate($this->order->dbObject('Printed'));
    }

    /**
     * Whether the shipping-labels module is installed (its ShippingLabels relation is present on the order).
     */
    public function getHasLabels(): bool
    {
        $labels = $this->shippingLabels();
        return $labels !== null && $labels->exists();
    }

    public function getLabelCount(): int
    {
        $labels = $this->shippingLabels();
        return $labels !== null ? (int) $labels->count() : 0;
    }

    /**
     * The tracking number of the most recent shipping label, or '' when there is none / no module.
     */
    public function getTrackingNumber(): string
    {
        $label = $this->latestLabel();
        return $label ? (string) $label->TrackingNumber : '';
    }

    /**
     * The carrier / method of the most recent label, shown as the head count (e.g. "PostNL").
     */
    public function getCountLabel(): string
    {
        $label = $this->latestLabel();
        if (!$label) {
            return '';
        }
        $carrier = (string) ($label->Carrier ?: $label->Provider);
        return trim($carrier);
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    /**
     * A pickup order (silvershop-suite/click-and-collect): the panel shows where and when it is collected instead of
     * tracking, label and dispatch.
     */
    public function getIsPickup(): bool
    {
        return $this->order->hasMethod('IsPickup') && (bool) $this->order->IsPickup();
    }

    /**
     * The store the order is collected at: its name and address, else the shipping method's name.
     */
    public function getPickupLocation(): ?DBHTMLText
    {
        if (!$this->getIsPickup()) {
            return null;
        }
        $html = $this->order->hasMethod('PickupLocationSummary') ? (string) $this->order->PickupLocationSummary() : '';
        if ($html === '' && $this->order->hasMethod('ShippingMethod')) {
            $html = Convert::raw2xml((string) $this->order->relField('ShippingMethod.Name'));
        }

        return DBHTMLText::create()->setValue($html);
    }

    /**
     * "awaiting", "ready" or "collected" for a pickup order, else ''.
     */
    public function getPickupState(): string
    {
        return $this->getIsPickup() && $this->order->hasMethod('PickupFulfilmentState')
            ? (string) $this->order->PickupFulfilmentState()
            : '';
    }

    public function getPickupStateLabel(): string
    {
        return match ($this->getPickupState()) {
            'collected' => _t(self::class . '.PICKUP_COLLECTED', 'Collected'),
            'ready' => _t(self::class . '.PICKUP_READY', 'Ready for pickup'),
            'awaiting' => _t(self::class . '.PICKUP_AWAITING', 'Not ready yet'),
            default => '',
        };
    }

    /**
     * The badge colour of {@see getPickupStateLabel()}.
     */
    public function getPickupStateVariant(): string
    {
        return match ($this->getPickupState()) {
            'collected' => 'success',
            'ready' => 'info',
            default => 'neutral',
        };
    }

    /**
     * The chosen pickup or delivery day (and time) from silvershop-suite/delivery-scheduling, in the shop's language.
     */
    public function getScheduleSummary(): string
    {
        return $this->order->hasMethod('HasSchedule') && $this->order->HasSchedule()
            && $this->order->hasMethod('SelectedWindowSummary')
            ? (string) $this->order->SelectedWindowSummary()
            : '';
    }

    /**
     * The order's shipping labels, or null when the optional shipping-labels module is absent. Fetched via a
     * dynamic method so this module has no hard dependency on it.
     */
    private function shippingLabels(): ?DataList
    {
        $relation = 'ShippingLabels';
        if (!$this->order->getSchema()->hasManyComponent(get_class($this->order), $relation)) {
            return null;
        }
        return $this->order->getComponents($relation);
    }

    /**
     * The most recent shipping label, or null when none / the module is absent.
     */
    private function latestLabel(): ?DataObject
    {
        return $this->shippingLabels()?->sort('Created', 'DESC')->first();
    }

    private function niceDate(mixed $field): string
    {
        return $field instanceof DBDatetime ? (string) $field->Nice() : '';
    }
}
