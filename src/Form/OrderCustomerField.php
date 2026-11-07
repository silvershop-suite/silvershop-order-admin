<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverStripe\Control\Controller;
use SilverStripe\Forms\FormField;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\Security\Member;

/**
 * The customer panel body, as a read-only self-rendering {@link FormField} component (same pattern as the
 * other converted panels): renders from the class-named template
 * (`templates/SilverShop/OrderAdmin/Form/OrderCustomerField.ss`) with the field as scope. It shows the buyer's
 * identity (name, member #, returning badge, email, phone) and, for a member, a "Customer details" foldout with
 * their order count, lifetime value, customer-since date and the order locale.
 *
 * Phone comes from the order's shipping (then billing) {@link Address}; the member stats come from the member's
 * non-hidden orders (the same set as {@see \SilverShop\Extension\MemberExtension::getPastOrders()}, replicated
 * here so the query is statically analysable). A guest order shows a "Guest" badge and no stats / open-member link.
 */
class OrderCustomerField extends FormField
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

    public function getName(): string
    {
        return $this->order->getName();
    }

    /**
     * Up to two uppercase initials for the avatar, from the customer name.
     */
    public function getInitials(): string
    {
        $name = trim($this->getName());
        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/\s+/', $name) ?: [$name];
        $initials = mb_substr($parts[0], 0, 1);
        if (count($parts) > 1) {
            $initials .= mb_substr((string) end($parts), 0, 1);
        }

        return mb_strtoupper($initials);
    }

    public function getEmail(): string
    {
        $email = (string) $this->order->getField('Email');
        if ($email === '' && $this->member() !== null) {
            $email = (string) $this->member()->Email;
        }

        return $email;
    }

    /**
     * The buyer's phone from the order's shipping (then billing) address, or null when neither has one.
     */
    public function getPhone(): ?string
    {
        foreach ([$this->order->ShippingAddress(), $this->order->BillingAddress()] as $address) {
            $phone = (string) $address->getField('Phone');
            if ($address->exists() && $phone !== '') {
                return $phone;
            }
        }

        return null;
    }

    public function getMemberId(): ?int
    {
        return $this->member()?->ID;
    }

    public function getIsReturning(): bool
    {
        return $this->pastOrders()->count() > 1;
    }

    public function getOrderCount(): int
    {
        return $this->pastOrders()->count();
    }

    public function getLifetimeNice(): string
    {
        $total = (float) array_sum($this->pastOrders()->column('Total'));

        return ShopCurrency::create()->setValue($total)->Nice();
    }

    /**
     * The member's "customer since" month, e.g. "Mar 2024", or null for a guest.
     */
    public function getCustomerSince(): ?string
    {
        $member = $this->member();
        if ($member === null) {
            return null;
        }

        $created = $member->dbObject('Created');

        return $created instanceof DBDate ? $created->Format('MMM y') : null;
    }

    public function getLocale(): string
    {
        return (string) $this->order->Locale;
    }

    /**
     * A link to the member in the Security admin, or null for a guest order.
     */
    public function getMemberLink(): ?string
    {
        $member = $this->member();
        if ($member === null) {
            return null;
        }

        return Controller::join_links('admin', 'security', 'users', 'EditForm', 'field', 'users', 'item', $member->ID, 'edit');
    }

    private function member(): ?Member
    {
        $member = $this->order->Member();

        return $member->exists() ? $member : null;
    }

    /**
     * The member's non-hidden orders (empty when there is no member).
     */
    private function pastOrders(): DataList
    {
        $member = $this->member();
        if ($member === null) {
            return Order::get()->filter('ID', 0);
        }

        return Order::get()->filter([
            'MemberID' => $member->ID,
            'Status:not' => Order::config()->get('hidden_status'),
        ]);
    }
}
