<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Service\AddressCloneService;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Security\Member;

/**
 * Covers clone-on-write for order addresses (decision Q6): editing a placed order's shared address must
 * create a new Address and leave the shared / member-default record untouched, while a cart or an address
 * only this order references is edited in place.
 */
class AddressCloneServiceTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testEditingSharedMemberDefaultClonesAndLeavesOriginalUntouched(): void
    {
        $member = Member::create();
        $member->Email = 'famke@example.test';
        $member->write();

        $shared = $this->makeAddress('Keizersgracht 123', 'Amsterdam');
        $shared->MemberID = $member->ID;
        $shared->write();

        $member->DefaultShippingAddressID = $shared->ID;
        $member->write();

        $order = Order::create();
        $order->Status = 'Processing';
        $order->MemberID = $member->ID;
        $order->ShippingAddressID = $shared->ID;
        $order->Total = 50;
        $order->write();

        $result = AddressCloneService::create()->applyEdit($order, 'ShippingAddress', [
            'Address' => 'Nieuwe Straat 1',
            'City' => 'Rotterdam',
            'State' => 'ZH',
            'Country' => 'NL',
        ]);

        // A brand-new row is created and the order re-pointed at it.
        $this->assertNotSame($shared->ID, $result->ID, 'Editing a shared address creates a NEW Address.');
        $this->assertSame('Nieuwe Straat 1', $result->Address, 'The clone carries the edited values.');
        $this->assertSame(0, (int) $result->MemberID, 'The clone is order-owned, not a member default.');

        $savedOrder = Order::get()->byID($order->ID);
        $this->assertSame((int) $result->ID, (int) $savedOrder->ShippingAddressID, 'The order points at the clone.');

        // The shared record and the member default are completely untouched.
        $reloadedShared = Address::get()->byID($shared->ID);
        $this->assertSame('Keizersgracht 123', $reloadedShared->Address, 'The shared record is unchanged.');
        $this->assertSame('Amsterdam', $reloadedShared->City, 'The shared record is unchanged.');

        $reloadedMember = Member::get()->byID($member->ID);
        $this->assertSame(
            (int) $shared->ID,
            (int) $reloadedMember->DefaultShippingAddressID,
            'The member default still points at the original address.'
        );
    }

    public function testEditingAddressSharedWithBillingClones(): void
    {
        // Shipping and billing both point at one row: editing shipping must not mutate the billing address.
        $shared = $this->makeAddress('Gedeeld 1', 'Utrecht');

        $order = Order::create();
        $order->Status = 'Processing';
        $order->ShippingAddressID = $shared->ID;
        $order->BillingAddressID = $shared->ID;
        $order->Total = 20;
        $order->write();

        $result = AddressCloneService::create()->applyEdit($order, 'ShippingAddress', [
            'Address' => 'Apart 2',
            'City' => 'Utrecht',
            'State' => 'UT',
            'Country' => 'NL',
        ]);

        $this->assertNotSame($shared->ID, $result->ID, 'Shared shipping/billing address is cloned on edit.');

        $savedOrder = Order::get()->byID($order->ID);
        $this->assertSame((int) $result->ID, (int) $savedOrder->ShippingAddressID);
        $this->assertSame((int) $shared->ID, (int) $savedOrder->BillingAddressID, 'Billing still points at the original.');
        $this->assertSame('Gedeeld 1', Address::get()->byID($shared->ID)->Address, 'The original is unchanged.');
    }

    public function testEditingUnsharedPlacedAddressIsInPlace(): void
    {
        $address = $this->makeAddress('Solo Straat 1', 'Den Haag');

        $order = Order::create();
        $order->Status = 'Processing';
        $order->ShippingAddressID = $address->ID;
        $order->Total = 10;
        $order->write();

        $result = AddressCloneService::create()->applyEdit($order, 'ShippingAddress', [
            'Address' => 'Solo Straat 2',
            'City' => 'Den Haag',
            'State' => 'ZH',
            'Country' => 'NL',
        ]);

        $this->assertSame((int) $address->ID, (int) $result->ID, 'An unshared placed address is edited in place.');
        $this->assertSame('Solo Straat 2', Address::get()->byID($address->ID)->Address);
    }

    public function testCartAddressIsEditedInPlace(): void
    {
        $address = $this->makeAddress('Oude Straat 1', 'Amsterdam');

        $cart = Order::create();
        $cart->Status = 'Cart';
        $cart->ShippingAddressID = $address->ID;
        $cart->write();

        $result = AddressCloneService::create()->applyEdit($cart, 'ShippingAddress', [
            'Address' => 'Oude Straat 2',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'Country' => 'NL',
        ]);

        $this->assertSame((int) $address->ID, (int) $result->ID, 'A cart edits its address in place.');
        $this->assertSame('Oude Straat 2', Address::get()->byID($address->ID)->Address);
    }

    public function testIsShared(): void
    {
        $service = AddressCloneService::create();

        $member = Member::create();
        $member->Email = 'owner@example.test';
        $member->write();

        $default = $this->makeAddress('Default 1', 'Amsterdam');
        $default->MemberID = $member->ID;
        $default->write();
        $member->DefaultBillingAddressID = $default->ID;
        $member->write();

        $order = Order::create();
        $order->Status = 'Processing';
        $order->MemberID = $member->ID;
        $order->ShippingAddressID = $default->ID;
        $order->write();

        $this->assertTrue($service->isShared($default, $order, 'ShippingAddress'), 'A member default is shared.');

        $solo = $this->makeAddress('Solo 1', 'Breda');
        $soloOrder = Order::create();
        $soloOrder->Status = 'Processing';
        $soloOrder->ShippingAddressID = $solo->ID;
        $soloOrder->write();

        $this->assertFalse(
            $service->isShared($solo, $soloOrder, 'ShippingAddress'),
            'An address only one order references is not shared.'
        );
    }

    private function makeAddress(string $street, string $city): Address
    {
        $address = Address::create();
        $address->Country = 'NL';
        $address->State = 'NH';
        $address->City = $city;
        $address->Address = $street;
        $address->write();

        return $address;
    }
}
