<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderFulfilmentField;
use SilverStripe\Dev\SapphireTest;

class OrderFulfilmentFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $required_extensions = [
        Order::class => [StubPickupScheduleExtension::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        StubPickupScheduleExtension::$pickup = false;
        StubPickupScheduleExtension::$state = 'awaiting';
        StubPickupScheduleExtension::$window = '';
    }

    /**
     * A pickup order shows the store, the pickup day and its pickup state, not tracking, label or dispatch.
     */
    public function testPickupOrderShowsStoreDayAndState(): void
    {
        StubPickupScheduleExtension::$pickup = true;
        StubPickupScheduleExtension::$state = 'ready';
        StubPickupScheduleExtension::$window = 'Monday 28 December 2026';
        $field = OrderFulfilmentField::create('Fulfilment', $this->makeOrder());

        $html = (string) $field->Field();
        $this->assertStringContainsString('Pickup at', $html);
        $this->assertStringContainsString('<strong>Voorstraat</strong>', $html);
        $this->assertStringContainsString('Pickup day', $html);
        $this->assertStringContainsString('Monday 28 December 2026', $html);
        $this->assertStringContainsString('Ready for pickup', $html);
        $this->assertStringContainsString('ss-badge--info', $html);
        $this->assertStringNotContainsString('Tracking', $html);
        $this->assertStringNotContainsString('Not dispatched', $html);
    }

    public function testDeliveryOrderShowsItsDay(): void
    {
        StubPickupScheduleExtension::$window = 'Tuesday 29 December 2026';
        $html = (string) OrderFulfilmentField::create('Fulfilment', $this->makeOrder())->Field();

        $this->assertStringContainsString('Delivery day', $html);
        $this->assertStringContainsString('Tuesday 29 December 2026', $html);
        $this->assertStringContainsString('Tracking', $html);
        $this->assertStringNotContainsString('Pickup at', $html);
    }

    public function testNotFulfilledByDefault(): void
    {
        $order = $this->makeOrder();
        $field = OrderFulfilmentField::create('Fulfilment', $order);

        $this->assertFalse($field->getIsDispatched());
        $this->assertFalse($field->getIsPrinted());
        $this->assertSame(0, $field->getLabelCount());
        $this->assertSame('', $field->getTrackingNumber());

        $html = (string) $field->Field();
        $this->assertStringContainsString('Fulfilment', $html);
        $this->assertStringContainsString('Not dispatched', $html);
    }

    public function testDispatchedAndPrintedState(): void
    {
        $order = $this->makeOrder();
        $order->Printed = '2026-10-13 09:58:00';
        $order->Dispatched = '2026-10-14 10:00:00';
        $order->write();

        $field = OrderFulfilmentField::create('Fulfilment', $order);
        $this->assertTrue($field->getIsPrinted());
        $this->assertTrue($field->getIsDispatched());
        $this->assertNotSame('', $field->getDispatchedNice());
        $this->assertStringContainsString('Dispatched', (string) $field->Field());
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }
}
