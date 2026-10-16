<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Service;

use InvalidArgumentException;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injectable;

/**
 * Clone-on-write for an order's addresses (decision Q6, 2026-10-16).
 *
 * An order's {@link Order::$ShippingAddress} / {@link Order::$BillingAddress} are has_one relations to
 * SHARED {@link Address} records: the same row can back the member's default address, the order's other
 * address, or other orders entirely. Editing a placed order's address in the CMS must therefore never
 * mutate that shared record — it must snapshot (clone) it first and re-point only this order.
 *
 * This service is the testable heart of that behaviour: {@link self::applyEdit()} decides, for a given
 * order + relation + set of new field values, whether to edit the current address in place (safe: a cart,
 * or an address only this order references) or to clone it (a placed order whose address is shared), and
 * returns the address the order now points at. {@link SilverShop\OrderAdmin\Form\OrderAddressItemRequest}
 * wires it into the {@link SilverShop\HasOneField\HasOneButtonField} save flow.
 */
class AddressCloneService
{
    use Injectable;

    /**
     * The two Order has_one relations this service manages.
     */
    public const RELATIONS = ['ShippingAddress', 'BillingAddress'];

    /**
     * Names of the editable {@link Address} database fields (Country, State, City, …). Submitted form
     * values are intersected with this list so only genuine address fields are copied onto a record.
     *
     * @return list<string>
     */
    public function addressFields(): array
    {
        /** @var array<string, mixed> $db */
        $db = Config::inst()->get(Address::class, 'db');

        return array_keys($db);
    }

    /**
     * Is $address shared beyond this order's single $relation pointer? It is considered shared when it is
     * one of the member's default addresses, when this same order's other relation also points at it, or
     * when any OTHER order references it. A shared address must be cloned rather than mutated.
     */
    public function isShared(Address $address, Order $order, string $relation): bool
    {
        $this->assertRelation($relation);

        if (!$address->isInDB()) {
            return false;
        }

        // A member's default shipping / billing address must never be mutated by an order edit.
        if ((int) $address->MemberID > 0) {
            $member = $address->Member();
            if ($member && $member->exists()) {
                $defaultShipping = (int) $member->getField('DefaultShippingAddressID');
                $defaultBilling = (int) $member->getField('DefaultBillingAddressID');
                if ($address->ID === $defaultShipping || $address->ID === $defaultBilling) {
                    return true;
                }
            }
        }

        // This order's other relation points at the same row (shipping == billing).
        $other = $relation === 'ShippingAddress' ? 'BillingAddress' : 'ShippingAddress';
        if ((int) $order->getField($other . 'ID') === (int) $address->ID) {
            return true;
        }

        // Any other order references it (via either relation).
        if ($address->ShippingAddressOrders()->exclude('ID', $order->ID)->exists()) {
            return true;
        }

        return $address->BillingAddressOrders()->exclude('ID', $order->ID)->exists();
    }

    /**
     * Should an edit to $order's $relation clone the current address rather than mutate it? Carts are
     * freely editable (their items/addresses are still a work in progress); a placed order clones only
     * when its current address is actually shared.
     */
    public function shouldClone(Order $order, string $relation, ?Address $current): bool
    {
        if ($order->IsCart()) {
            return false;
        }
        if (!$current || !$current->isInDB()) {
            return false;
        }

        return $this->isShared($current, $order, $relation);
    }

    /**
     * Apply an edit to $order's $relation address, cloning on write when required, and return the address
     * the order now points at. When a clone is made the original (shared / member-default) record is left
     * completely untouched and a brand-new, order-owned Address is created and linked.
     *
     * @param array<string, mixed> $values new address field values, keyed by Address db field name
     */
    public function applyEdit(Order $order, string $relation, array $values): Address
    {
        $this->assertRelation($relation);

        $current = Address::get()->byID((int) $order->getField($relation . 'ID'));

        if ($this->shouldClone($order, $relation, $current)) {
            // Copy the shared record's fields into a brand-new, unwritten row (duplicate(false) resets the
            // ID to 0), then detach it from any member so it can never be mistaken for a default address.
            /** @var Address $address */
            $address = $current->duplicate(false, []);
            $address->MemberID = 0;
        } else {
            $address = ($current && $current->isInDB()) ? $current : Address::create();
        }

        $this->applyValues($address, $values);
        $address->write();

        if ((int) $order->getField($relation . 'ID') !== (int) $address->ID) {
            $order->setField($relation . 'ID', $address->ID);
            $order->write();
        }

        return $address;
    }

    /**
     * Copy only recognised Address db fields from the submitted values onto the record.
     *
     * @param array<string, mixed> $values
     */
    private function applyValues(Address $address, array $values): void
    {
        foreach ($this->addressFields() as $field) {
            if (array_key_exists($field, $values)) {
                $address->setField($field, $values[$field]);
            }
        }
    }

    private function assertRelation(string $relation): void
    {
        if (!in_array($relation, self::RELATIONS, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown order address relation "%s"; expected one of %s.',
                $relation,
                implode(', ', self::RELATIONS)
            ));
        }
    }
}
