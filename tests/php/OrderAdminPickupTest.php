<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Extension\OrderAdminExtension;
use SilverStripe\Dev\SapphireTest;

/**
 * A pickup order (click-and-collect, here a stub): no empty address panels, and the summary says how far the
 * pickup is instead of "Not dispatched".
 */
class OrderAdminPickupTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $required_extensions = [
        Order::class => [StubPickupScheduleExtension::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->logInWithPermission('ADMIN');
        StubPickupScheduleExtension::$pickup = true;
        StubPickupScheduleExtension::$state = 'ready';
        StubPickupScheduleExtension::$window = '';
    }

    private function order(): Order
    {
        $order = Order::create();
        $order->Status = 'Paid';
        $order->write();

        return $order;
    }

    public function testPickupWithoutAddressesHasNoAddressRow(): void
    {
        $fields = $this->order()->getCMSFields();

        $this->assertNotNull($fields->fieldByName('Root.Main.OrderAdminMain'));
        $this->assertNull($fields->dataFieldByName('OrderAdminAddresses') ?? $this->findField($fields, 'OrderAdminAddresses'));
    }

    public function testPickupShowsOnlyTheAddressItHas(): void
    {
        $order = $this->order();
        $address = Address::create(['Address' => 'Voorstraat 10', 'PostalCode' => '2611 JJ', 'City' => 'Delft', 'State' => 'Zuid-Holland', 'Country' => 'NL']);
        $address->write();
        $order->BillingAddressID = $address->ID;
        $order->write();

        $fields = $order->getCMSFields();

        $this->assertNotNull($this->findField($fields, 'OrderAdminBillingAddress'));
        $this->assertNull($this->findField($fields, 'OrderAdminShippingAddress'));
    }

    public function testADeliveryOrderKeepsBothAddressPanels(): void
    {
        StubPickupScheduleExtension::$pickup = false;
        $fields = $this->order()->getCMSFields();

        $this->assertNotNull($this->findField($fields, 'OrderAdminShippingAddress'));
        $this->assertNotNull($this->findField($fields, 'OrderAdminBillingAddress'));
    }

    public function testSummarySaysPickupAndItsState(): void
    {
        /** @var Order&OrderAdminExtension $order */
        $order = $this->order();

        $this->assertSame('Pickup', $order->OrderAdminFulfilmentHeading());
        $this->assertSame('Ready for pickup', $order->OrderAdminFulfilmentLabel());
        $this->assertSame('info', $order->OrderAdminFulfilmentToken());
        $this->assertSame('store', $order->OrderAdminFulfilmentGlyph());

        StubPickupScheduleExtension::$pickup = false;
        $this->assertSame('Fulfilment', $order->OrderAdminFulfilmentHeading());
        $this->assertSame('Unfulfilled', $order->OrderAdminFulfilmentLabel());
    }

    /**
     * Without a module that makes documents (invoicing, shipping labels) the empty panel doesn't send the editor to
     * actions that aren't there.
     */
    public function testEmptyDocumentsTextOnlyPointsToActionsThatExist(): void
    {
        $field = \SilverShop\OrderAdmin\Form\OrderDocumentsField::create('Docs', $this->order());

        $this->assertFalse($field->getCanCreate());
        $html = (string) $field->Field();
        $this->assertStringContainsString('No documents yet.', $html);
        $this->assertStringNotContainsString('Order actions', $html);
    }

    private function findField(\SilverStripe\Forms\FieldList $fields, string $name): ?\SilverStripe\Forms\FormField
    {
        foreach ($fields->flattenFields() as $field) {
            if ($field->getName() === $name) {
                return $field;
            }
        }
        foreach ($fields as $field) {
            if ($field instanceof \SilverStripe\Forms\CompositeField) {
                $found = $this->findField($field->getChildren(), $name);
                if ($found) {
                    return $found;
                }
            }
            if ($field->getName() === $name) {
                return $field;
            }
        }

        return null;
    }
}
