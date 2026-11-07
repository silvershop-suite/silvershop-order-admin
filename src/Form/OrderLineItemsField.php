<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Forms\FormField;

/**
 * The line-items panel body, as a read-only self-rendering {@link FormField} component (same pattern as
 * {@link OrderStatusStepperField}): it renders from the template named after its class
 * (`templates/SilverShop/OrderAdmin/Form/OrderLineItemsField.ss`, resolved by {@see FormField::getTemplates()}),
 * reproducing the approved v4 items table but driven by the order's real items and modifiers.
 *
 * The table body is rendered with `<% with $Order %>` so it uses SilverShop's own native accessors
 * ($Items / $Buyable.Image / $TableTitle / $UnitPrice.Nice / $Quantity / $Total.Nice, and the $Modifiers /
 * $ShowInTable / $TableValue.Nice / $SubTotal.Nice / $Total.Nice / $Currency subtotals), so the currency and
 * negative-amount formatting match the storefront exactly. The component itself only supplies the head's count
 * and the read-only badge. Read-only: editing quantities on a Cart (the v4 GridField case) is a later slice, and
 * the per-modifier glyphs (ticket / truck / percent) in the v4 design are not reinstated yet.
 */
class OrderLineItemsField extends FormField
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

    /**
     * The order, for the template's `<% with $Order %>` block (native item / modifier / totals accessors).
     */
    public function getOrder(): Order
    {
        return $this->order;
    }

    /**
     * The muted head count, e.g. "2 lines · 3 items" (lines = distinct items, items = summed quantity).
     */
    public function getCountLabel(): string
    {
        $items = $this->order->Items();

        return _t(
            self::class . '.COUNT',
            '{lines} lines · {items} items',
            ['lines' => $items->count(), 'items' => (int) array_sum($items->column('Quantity'))]
        );
    }

    /**
     * Whether the order has left the cart (drives the read-only badge).
     */
    public function getIsPlaced(): bool
    {
        return (string) $this->order->Status !== 'Cart';
    }
}
