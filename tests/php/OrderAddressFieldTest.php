<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderAddressField;
use SilverStripe\Dev\SapphireTest;

class OrderAddressFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testShippingAddressLeadsWithName(): void
    {
        // Core alone requires State unconditionally (the address-formats module relaxes that per country);
        // here, with no formatter extension, the panel shows the generic layout.
        $order = $this->order();
        $order->ShippingAddressID = $this->address([
            'FirstName' => 'Emma',
            'Surname' => 'Johnson',
            'Address' => '350 Fifth Avenue',
            'City' => 'New York',
            'State' => 'NY',
            'PostalCode' => '10118',
            'Country' => 'US',
        ])->ID;
        $order->write();

        $field = OrderAddressField::create('A', $order, 'Shipping');

        $this->assertSame('truck', $field->getGlyph());
        $this->assertTrue($field->getHasAddress());
        $this->assertSame('Emma Johnson', $field->getLeadLine());

        $lines = $field->getLines()->column('Text');
        $this->assertContains('350 Fifth Avenue', $lines);
        $this->assertContains('10118 New York', $lines);
    }

    public function testBillingAddressLeadsWithCompanyAndAttn(): void
    {
        $order = $this->order();
        $order->BillingAddressID = $this->address([
            'Company' => 'Studio Johnson LLC',
            'FirstName' => 'Emma',
            'Surname' => 'Johnson',
            'Address' => '350 Fifth Avenue',
            'City' => 'New York',
            'State' => 'NY',
            'PostalCode' => '10118',
            'Country' => 'US',
        ])->ID;
        $order->write();

        $field = OrderAddressField::create('A', $order, 'Billing');

        $this->assertSame('receipt', $field->getGlyph());
        $this->assertSame('Studio Johnson LLC', $field->getLeadLine());
        $this->assertContains('Attn. Emma Johnson', $field->getLines()->column('Text'));
    }

    public function testExtensionCanRewriteAddressLines(): void
    {
        // The `updateAddressLines` seam lets a module (address-formats) rewrite the lines from the outside,
        // so the order-admin needs no dependency on it.
        OrderAddressField::add_extension(StubAddressLinesExtension::class);

        try {
            $order = $this->order();
            $order->ShippingAddressID = $this->address([
                'FirstName' => 'Emma',
                'Surname' => 'Johnson',
                'Address' => '350 Fifth Avenue',
                'City' => 'New York',
                'State' => 'NY',
                'PostalCode' => '10118',
                'Country' => 'US',
            ])->ID;
            $order->write();

            $lines = OrderAddressField::create('A', $order, 'Shipping')->getLines()->column('Text');
            $this->assertContains('REWRITTEN BY EXTENSION', $lines);
            $this->assertNotContains('350 Fifth Avenue', $lines, 'The extension replaced the generic lines.');
        } finally {
            OrderAddressField::remove_extension(StubAddressLinesExtension::class);
        }
    }

    public function testMissingAddressShowsEmptyState(): void
    {
        $field = OrderAddressField::create('A', $this->order(), 'Shipping');

        $this->assertFalse($field->getHasAddress());
        $this->assertStringContainsString('No address', (string) $field->Field());
    }

    private function order(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }

    /** @param array<string, mixed> $data */
    private function address(array $data): Address
    {
        $address = Address::create();
        foreach ($data as $field => $value) {
            $address->$field = $value;
        }
        $address->write();

        return $address;
    }
}
