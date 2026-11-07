<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCountry;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * A shipping- or billing-address panel BODY, as a read-only self-rendering {@link FormField} component (same
 * pattern as the other converted panels). One class serves both cards: the constructor's $which ("Shipping" or
 * "Billing") selects the order's {@link Order::ShippingAddress()} / {@link Order::BillingAddress()}, and
 * getHeading()/getGlyph() supply the title + icon the wrapping PanelField puts in its head. The body is the
 * formatted address: a bold lead line (the company, else the name), then the attention line (when there is a
 * company), street lines, postcode + city, state and the resolved country name.
 *
 * The head (icon + title) and the clone-on-write Edit action belong to the wrapping
 * {@link \SilverShop\CmsUi\Forms\PanelField}: it is created with this field's heading + icon and given the Edit
 * control via {@see \SilverShop\CmsUi\Forms\PanelField::setActionsField()} (a live
 * {@link \SilverShop\HasOneField\HasOneButtonField} kept as a real field so its detail-form route resolves,
 * placed by the head's flexbox). This field renders only the address body.
 */
class OrderAddressField extends FormField
{
    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_STRUCTURAL;

    private Order $order;

    private string $which;

    public function __construct(string $name, Order $order, string $which)
    {
        $this->order = $order;
        $this->which = $which === 'Billing' ? 'Billing' : 'Shipping';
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

    public function getHeading(): string
    {
        return $this->which === 'Billing'
            ? _t(self::class . '.BILLING', 'Billing address')
            : _t(self::class . '.SHIPPING', 'Shipping address');
    }

    public function getGlyph(): string
    {
        return $this->which === 'Billing' ? 'receipt' : 'truck';
    }

    public function getHasAddress(): bool
    {
        return $this->address()->exists();
    }

    /**
     * The bold lead line: the company when set, otherwise the person's name.
     */
    public function getLeadLine(): string
    {
        $address = $this->address();
        $company = trim((string) $address->Company);

        return $company !== '' ? $company : trim($address->getName());
    }

    /**
     * The remaining address lines (attention, street, postcode + city, state, country), empties removed.
     *
     * @return ArrayList<ArrayData>
     */
    public function getLines(): ArrayList
    {
        $address = $this->address();
        $lines = ArrayList::create();

        // The company-or-name lead is the bold first line; add an attention line when a company is named.
        $name = trim($address->getName());
        if (trim((string) $address->Company) !== '' && $name !== '') {
            $lines->push(ArrayData::create(['Text' => _t(self::class . '.ATTN', 'Attn. {name}', ['name' => $name])]));
        }

        foreach ($this->addressLines() as $text) {
            $lines->push(ArrayData::create(['Text' => $text]));
        }

        return $lines;
    }

    /**
     * The street-through-country lines, as a generic Western layout, then handed to the `updateAddressLines`
     * extension hook so an installed module can rewrite them per country without the order-admin depending on
     * it. The optional silvershop-suite/address-formats module (a `suggest`) hooks in there (NL drops State, US
     * packs "City, State ZIP", ...); with no such extension the generic layout stands, so the panel works alone.
     *
     * @return list<string>
     */
    private function addressLines(): array
    {
        $address = $this->address();

        $lines = array_values(array_filter([
            trim((string) $address->Address),
            trim((string) $address->AddressLine2),
            trim(trim((string) $address->PostalCode . ' ' . (string) $address->City)),
            trim((string) $address->State),
            $this->countryName(),
        ], static fn (string $line): bool => $line !== ''));

        $this->extend('updateAddressLines', $lines, $address);

        return $lines;
    }

    private function countryName(): string
    {
        $country = $this->address()->dbObject('Country');

        return $country instanceof ShopCountry ? $country->Nice() : trim((string) $this->address()->getField('Country'));
    }

    private function address(): Address
    {
        return $this->which === 'Billing' ? $this->order->BillingAddress() : $this->order->ShippingAddress();
    }
}
