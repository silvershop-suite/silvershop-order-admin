<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\OrderAdmin\Form\OrderLineItemsField;
use SilverStripe\Dev\SapphireTest;

class OrderLineItemsFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [TestOrderItem::class];

    protected static $required_extensions = [
        OrderItem::class => [StubPersonalisationExtension::class, StubLineDetailsExtension::class],
    ];

    /**
     * The personal text of a line (personalisation) shows under the product: what to make. Escaped.
     */
    public function testPersonalTextShowsUnderTheLine(): void
    {
        $order = $this->makeOrder('Processing');
        $item = TestOrderItem::create();
        $item->OrderID = $order->ID;
        $item->UnitPrice = 12.5;
        $item->Quantity = 1;
        $item->write();

        $html = (string) OrderLineItemsField::create('L', $order)->Field();

        $this->assertStringContainsString('oa-item__personal', $html);
        $this->assertStringContainsString('Opschrift:', $html);
        $this->assertStringContainsString('Voor &lt;oma&gt;', $html);
    }

    /**
     * Rows another module adds under a line (updateOrderAdminLineDetails) show there too. Escaped.
     */
    public function testRowsOfOtherModulesShowUnderTheLine(): void
    {
        $order = $this->makeOrder('Processing');
        $item = TestOrderItem::create();
        $item->OrderID = $order->ID;
        $item->UnitPrice = 45;
        $item->Quantity = 1;
        $item->write();

        $html = (string) OrderLineItemsField::create('L', $order)->Field();

        $this->assertStringContainsString('oa-item__details', $html);
        $this->assertStringContainsString('Attendee 1:', $html);
        $this->assertStringContainsString('Anna &lt;anna@example.com&gt;', $html);
    }

    public function testCountLabelAndPlacedBadge(): void
    {
        $order = $this->makeOrder('Processing');
        $this->addItem($order, 10.0, 3);

        $field = OrderLineItemsField::create('L', $order);

        $this->assertSame('1 lines · 3 items', $field->getCountLabel());
        $this->assertTrue($field->getIsPlaced(), 'A placed order shows the read-only badge.');
    }

    public function testCartOrderIsNotPlaced(): void
    {
        $order = Order::create();
        $order->Status = 'Cart';
        $order->write();

        $this->assertFalse(OrderLineItemsField::create('L', $order)->getIsPlaced());
    }

    public function testRendersTableStructure(): void
    {
        // Render on an empty order: exercises the head + table + totals foot without needing a full
        // Product_OrderItem (real item rows are covered by the live admin verification).
        $order = $this->makeOrder('Processing');

        $field = OrderLineItemsField::create('L', $order);
        $html = (string) $field->Field();

        $this->assertStringContainsString('oa-table', $html);
        $this->assertStringContainsString('Line items', $html);
        $this->assertStringContainsString('Subtotal', $html, 'The totals foot is rendered.');
        $this->assertSame($order->ID, $field->getOrder()->ID, 'The field exposes its order to the template.');
    }

    private function makeOrder(string $status): Order
    {
        $order = Order::create();
        $order->Status = $status;
        $order->write();

        return $order;
    }

    private function addItem(Order $order, float $unitPrice, int $quantity): void
    {
        $item = OrderItem::create();
        $item->OrderID = $order->ID;
        $item->UnitPrice = $unitPrice;
        $item->Quantity = $quantity;
        $item->write();
    }
}
