<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverShop\OrderAdmin\Extension\OrderAdminExtension;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\Member;
use Symbiote\GridFieldExtensions\GridFieldEditableColumns;

class OrderAdminExtensionTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testExtensionIsApplied(): void
    {
        $this->assertTrue(
            Order::has_extension(OrderAdminExtension::class),
            'OrderAdminExtension should be applied to Order.'
        );
    }

    public function testSummaryHeaderAddedToMain(): void
    {
        $order = $this->makeOrder();
        $fields = $order->getCMSFields();

        $header = $fields->fieldByName('Root.Main.OrderAdminSummary');
        $this->assertInstanceOf(LiteralField::class, $header, 'The summary header is added to Root.Main.');

        $html = (string) $header->Field();
        $this->assertStringContainsString('ssoa-summary', $html);
        $this->assertStringContainsString((string) $order->Reference, $html, 'Header shows the order reference.');
        // The money block renders the computed paid/outstanding cells.
        $this->assertStringContainsString('ssoa-money__cell--paid', $html);
        $this->assertStringContainsString('ssoa-money__cell--outstanding', $html);
    }

    public function testHeaderIsNotAddedForUnsavedOrder(): void
    {
        $order = Order::create();
        $fields = $order->getCMSFields();

        $this->assertNull(
            $fields->fieldByName('Root.Main.OrderAdminSummary'),
            'No header for an order that is not yet in the database.'
        );
    }

    public function testCoreOnlyRegroup(): void
    {
        // On a core-only install the only tab to re-group is core's own Modifiers tab, which becomes
        // the Adjustments tab. There are no document modules, so no Documents tab is created.
        $order = $this->makeOrder();
        $fields = $order->getCMSFields();

        $this->assertInstanceOf(Tab::class, $fields->fieldByName('Root.Adjustments'), 'Modifiers regrouped under Adjustments.');
        $this->assertNull($fields->fieldByName('Root.Modifiers'), 'The flat Modifiers tab is gone.');
        $this->assertNull($fields->fieldByName('Root.Documents'), 'No Documents tab without the document modules.');
    }

    public function testRegroupWithFeatureModuleTabs(): void
    {
        // Simulate the fully-loaded form (as it would look after invoicing / ledger / shipping-labels /
        // discounts have run) so the re-group is exercised without those modules being installed.
        $order = $this->makeOrder();

        $fields = FieldList::create(
            TabSet::create(
                'Root',
                Tab::create('Main', LiteralField::create('Status', 'x')),
                Tab::create('Invoices', GridField::create('Invoices')),
                Tab::create('CreditMemos', GridField::create('CreditMemos')),
                Tab::create('ShippingLabels', GridField::create('ShippingLabels')),
                Tab::create('PackingSlip', LiteralField::create('PackingSlipPreview', '<iframe></iframe>')),
                Tab::create('Modifiers', GridField::create('Modifiers')),
                Tab::create('Discounts', GridField::create('AppliedDiscounts')),
                Tab::create('Ledger', GridField::create('LedgerEntries'))
            )
        );

        $extension = $order->getExtensionInstance(OrderAdminExtension::class);
        $this->assertInstanceOf(OrderAdminExtension::class, $extension);
        $extension->setOwner($order);
        $extension->updateCMSFields($fields);

        // --- Documents: nested tab set with the four document sources moved in. ---
        $this->assertInstanceOf(TabSet::class, $fields->fieldByName('Root.Documents'));
        $this->assertNotNull($fields->fieldByName('Root.Documents.Invoices.Invoices'));
        $this->assertNotNull($fields->fieldByName('Root.Documents.CreditMemos.CreditMemos'));
        $this->assertNotNull($fields->fieldByName('Root.Documents.ShippingLabels.ShippingLabels'));
        $this->assertNotNull($fields->fieldByName('Root.Documents.PackingSlip.PackingSlipPreview'));
        $this->assertNull($fields->fieldByName('Root.Invoices'), 'Old Invoices tab removed.');
        $this->assertNull($fields->fieldByName('Root.ShippingLabels'), 'Old ShippingLabels tab removed.');
        $this->assertNull($fields->fieldByName('Root.PackingSlip'), 'Old PackingSlip tab removed.');

        // --- Adjustments: flat tab holding Modifiers + Discounts. ---
        $this->assertInstanceOf(Tab::class, $fields->fieldByName('Root.Adjustments'));
        $this->assertNotNull($fields->fieldByName('Root.Adjustments.Modifiers'));
        $this->assertNotNull($fields->fieldByName('Root.Adjustments.AppliedDiscounts'));
        $this->assertNull($fields->fieldByName('Root.Modifiers'), 'Old Modifiers tab removed.');
        $this->assertNull($fields->fieldByName('Root.Discounts'), 'Old Discounts tab removed.');

        // --- Ledger stays its own audit tab. ---
        $this->assertInstanceOf(Tab::class, $fields->fieldByName('Root.Ledger'));

        // --- Header still inserted. ---
        $this->assertInstanceOf(LiteralField::class, $fields->fieldByName('Root.Main.OrderAdminSummary'));
    }

    public function testStatusClassMapping(): void
    {
        $order = Order::create();

        $order->Status = 'Processing';
        $this->assertSame('processing', $order->OrderAdminStatusClass());

        $order->Status = 'AdminCancelled';
        $this->assertSame('cancelled', $order->OrderAdminStatusClass());

        $order->Status = 'MemberCancelled';
        $this->assertSame('cancelled', $order->OrderAdminStatusClass());

        $order->Status = 'Cart';
        $this->assertSame('neutral', $order->OrderAdminStatusClass());
    }

    public function testDerivedPaymentState(): void
    {
        $order = Order::create();

        // Nothing paid on a non-zero order => unpaid.
        $order->Total = 100;
        $this->assertSame('unpaid', $order->OrderAdminPaymentState());
        $this->assertSame('Unpaid', $order->OrderAdminPaymentLabel());

        // A zero-total order has nothing outstanding => paid.
        $order->Total = 0;
        $this->assertSame('paid', $order->OrderAdminPaymentState());
    }

    public function testDerivedPaymentStatePartial(): void
    {
        // A captured payment smaller than the total => partially paid (derived pill).
        $order = $this->makeOrder();
        $order->Total = 100;
        $order->write();

        $payment = Payment::create()->init('Manual', 40, 'USD');
        $payment->Status = 'Captured';
        $payment->write();
        $order->Payments()->add($payment);

        $this->assertSame('partial', $order->OrderAdminPaymentState());
        $this->assertSame('Partially paid', $order->OrderAdminPaymentLabel());
    }

    public function testDerivedFulfilmentState(): void
    {
        $order = Order::create();
        $this->assertSame('unfulfilled', $order->OrderAdminFulfilmentState());
        $this->assertSame('neutral', $order->OrderAdminFulfilmentClass());

        $order->Printed = '2026-10-12 10:00:00';
        $this->assertSame('printed', $order->OrderAdminFulfilmentState());
        $this->assertSame('sent', $order->OrderAdminFulfilmentClass());

        $order->Dispatched = '2026-10-12 11:00:00';
        $this->assertSame('dispatched', $order->OrderAdminFulfilmentState());
        $this->assertSame('complete', $order->OrderAdminFulfilmentClass());
    }

    public function testPlacedOrderLineItemsAreReadOnly(): void
    {
        // A placed order's items grid is a frozen financial record: read-only data columns, no inline edit.
        $order = $this->makeOrder();
        $fields = $order->getCMSFields();

        $grid = $fields->fieldByName('Root.Main.Content');
        $this->assertInstanceOf(GridField::class, $grid, 'Content is a styled GridField, not the raw receipt HTML.');
        $this->assertNull(
            $grid->getConfig()->getComponentByType(GridFieldEditableColumns::class),
            'A placed order\'s line items are not inline-editable.'
        );
        $this->assertNotNull($grid->getConfig()->getComponentByType(GridFieldDataColumns::class));
    }

    public function testCartOrderQuantityIsEditable(): void
    {
        // Only a Cart order's quantities may be edited inline.
        $order = Order::create();
        $order->Status = 'Cart';
        $order->write();

        $grid = $order->getCMSFields()->fieldByName('Root.Main.Content');
        $this->assertInstanceOf(GridField::class, $grid);
        $this->assertNotNull(
            $grid->getConfig()->getComponentByType(GridFieldEditableColumns::class),
            'A cart order\'s quantities are inline-editable.'
        );
    }

    public function testNotesFieldIsAlwaysEditable(): void
    {
        $order = $this->makeOrder();
        $notes = $order->getCMSFields()->dataFieldByName('Notes');
        $this->assertNotNull($notes, 'Notes is an always-on editable field, even when empty.');
    }

    public function testCanManageOrdersPermissionGate(): void
    {
        $order = $this->makeOrder();

        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $this->assertTrue($order->canManageOrders(), 'A member with SHOP_MANAGE_ORDERS may manage orders.');

        $plain = Member::create();
        $plain->Email = 'plain@example.test';
        $plain->write();
        $this->logInAs($plain);
        $this->assertFalse(
            $order->canManageOrders(),
            'A member without the permission or CMS access may not manage orders.'
        );
    }

    public function testGuidedTransitionRequiresPermission(): void
    {
        $order = $this->makeOrder(); // status Processing
        $plain = Member::create();
        $plain->Email = 'nope@example.test';
        $plain->write();
        $this->logInAs($plain);

        $order->doOrderAdminMarkSent();

        $order = Order::get()->byID($order->ID);
        $this->assertSame('Processing', $order->Status, 'A member without permission cannot change the status.');
    }

    public function testGuidedTransitionMarksSentAndLogsPrivateNote(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');

        $order = $this->makeOrder(); // status Processing
        $message = $order->doOrderAdminMarkSent();
        $this->assertIsString($message);

        $saved = Order::get()->byID($order->ID);
        $this->assertSame('Sent', $saved->Status, 'Processing → Sent is applied.');
        $this->assertNotEmpty($saved->Dispatched, 'Marking sent stamps the Dispatched datetime.');

        $log = OrderStatusLog::get()->filter('OrderID', $order->ID)->sort('ID', 'DESC')->first();
        $this->assertInstanceOf(OrderStatusLog::class, $log, 'A status-log entry is recorded.');
        $this->assertFalse((bool) $log->SentToCustomer, 'The admin note never emails the customer (Q4).');
        $this->assertFalse((bool) $log->VisibleToCustomer, 'The admin note is private.');
    }

    public function testGuidedTransitionIsStateAware(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');

        $order = $this->makeOrder();
        $order->Status = 'Sent';
        $order->write();

        // Mark-as-paid is only valid from Unpaid; from Sent it must be refused without changing status.
        $order->doOrderAdminMarkPaid();

        $saved = Order::get()->byID($order->ID);
        $this->assertSame('Sent', $saved->Status, 'A non-applicable transition is a no-op.');
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->FirstName = 'Famke';
        $order->Surname = 'de Vries';
        $order->Email = 'famke.devries@example.nl';
        $order->Status = 'Processing'; // a placed status, so a Reference is generated on write
        $order->Total = 253.95;
        $order->write();

        return $order;
    }
}
