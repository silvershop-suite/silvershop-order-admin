<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderCheckoutNoteField;
use SilverStripe\Dev\SapphireTest;

class OrderCheckoutNoteFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testRendersTheCustomerNote(): void
    {
        $order = $this->makeOrder();
        $order->Notes = 'Leave with the neighbour at number 125';
        $order->write();

        $field = OrderCheckoutNoteField::create('Note', $order);
        $this->assertTrue($field->getHasNote());
        $this->assertSame('Leave with the neighbour at number 125', $field->getNote());
        $this->assertStringContainsString('Leave with the neighbour', (string) $field->Field());
    }

    public function testEmptyStateWhenNoNote(): void
    {
        $order = $this->makeOrder();
        $field = OrderCheckoutNoteField::create('Note', $order);

        $this->assertFalse($field->getHasNote());
        $this->assertStringContainsString('No note', (string) $field->Field());
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }
}
