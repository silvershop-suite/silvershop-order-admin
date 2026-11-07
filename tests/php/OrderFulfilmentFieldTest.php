<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderFulfilmentField;
use SilverStripe\Dev\SapphireTest;

class OrderFulfilmentFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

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
