<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Forms\FormField;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;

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
