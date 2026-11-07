<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderCustomerField;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Security\Member;

class OrderCustomerFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testMemberIdentityAndInitials(): void
    {
        $member = Member::create();
        $member->FirstName = 'Emma';
        $member->Surname = 'Johnson';
        $member->Email = 'emma.johnson@example.nl';
        $member->write();

        $order = $this->order('Emma', 'Johnson', 'emma.johnson@example.nl', $member->ID);

        $field = OrderCustomerField::create('C', $order);

        $this->assertSame('EJ', $field->getInitials());
        $this->assertSame($member->ID, $field->getMemberId());
        $this->assertStringContainsString('emma.johnson@example.nl', $field->getEmail());
        $this->assertNotNull($field->getMemberLink(), 'A member order links to the Security admin.');
    }

    public function testReturningWhenMemberHasPriorOrders(): void
    {
        $member = Member::create();
        $member->Email = 'repeat@example.nl';
        $member->write();

        $first = $this->order('Repeat', 'Buyer', 'repeat@example.nl', $member->ID);
        $this->assertFalse(OrderCustomerField::create('C', $first)->getIsReturning(), 'One order is not returning.');

        $second = $this->order('Repeat', 'Buyer', 'repeat@example.nl', $member->ID);
        $this->assertTrue(OrderCustomerField::create('C', $second)->getIsReturning(), 'A prior order makes them returning.');
        $this->assertSame(2, OrderCustomerField::create('C', $second)->getOrderCount());
    }

    public function testGuestOrderHasNoMemberChrome(): void
    {
        $order = $this->order('Jan', 'Jansen', 'jan@example.nl', 0);

        $field = OrderCustomerField::create('C', $order);

        $this->assertNull($field->getMemberId());
        $this->assertNull($field->getMemberLink());
        $this->assertFalse($field->getIsReturning());

        $html = (string) $field->Field();
        $this->assertStringContainsString('oa-person', $html);
        $this->assertStringContainsString('Jan Jansen', $html);
    }

    private function order(string $first, string $surname, string $email, int $memberId): Order
    {
        $order = Order::create();
        $order->FirstName = $first;
        $order->Surname = $surname;
        $order->Email = $email;
        $order->Status = 'Processing';
        $order->MemberID = $memberId;
        $order->write();

        return $order;
    }
}
