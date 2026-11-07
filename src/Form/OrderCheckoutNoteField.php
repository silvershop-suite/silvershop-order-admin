<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Forms\FormField;

/**
 * The "note at checkout" callout (right rail), as a read-only self-rendering {@link FormField} component
 * (same pattern as {@link OrderPaymentsField}): it renders the customer's own remark left during checkout,
 * read live from the core `Order.Notes` field. Empty when the customer left nothing.
 */
class OrderCheckoutNoteField extends FormField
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

    public function getHasNote(): bool
    {
        return trim((string) $this->order->Notes) !== '';
    }

    public function getNote(): string
    {
        return trim((string) $this->order->Notes);
    }
}
