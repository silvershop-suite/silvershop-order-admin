<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\CmsUi\Forms\GridLayoutField;
use SilverShop\HasOneField\HasOneButtonField;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverShop\OrderAdmin\Extension\OrderAdminExtension;
use SilverShop\OrderAdmin\Form\OrderAddressItemRequest;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldDetailForm;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\Member;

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

    public function testMainScaffoldBuilt(): void
    {
        // Root.Main is rebuilt as a single cms-ui GridLayoutField (the v4 scaffold); core's raw scaffolded
        // fields (Status dropdown, Content receipt, Addresses) are cleared out.
        $order = $this->makeOrder();
        $fields = $order->getCMSFields();

        $this->assertInstanceOf(
            GridLayoutField::class,
            $fields->fieldByName('Root.Main.OrderAdminMain'),
            'Root.Main is rebuilt as the cms-ui GridLayoutField scaffold.'
        );
        $this->assertNull($fields->fieldByName('Root.Main.Content'), 'Core\'s read-only Content receipt is replaced.');
        $this->assertNull($fields->fieldByName('Root.Main.Addresses'), 'Core\'s Addresses render is replaced.');
        $this->assertNull($fields->dataFieldByName('Status'), 'Core\'s raw Status dropdown is removed from the edit form.');
    }

    public function testSummaryHeaderRendersOrderData(): void
    {
        // The summary / info card is the one FUNCTIONAL panel in the scaffold: it renders the order's real
        // reference, the derived status/payment/fulfilment badges and the paid/outstanding totals strip.
        $order = $this->makeOrder();
        $html = (string) $order->renderWith('SilverShop\\OrderAdmin\\Includes\\OrderSummaryHeader');

        $this->assertStringContainsString((string) $order->Reference, $html, 'Header shows the order reference.');
        $this->assertStringContainsString('oa-money__cell--paid', $html);
        $this->assertStringContainsString('oa-money__cell--settled', $html);
        // cms-ui badge + a derived token (a Processing order maps to the info token).
        $this->assertStringContainsString('ss-badge--info', $html);
    }

    public function testScaffoldNotBuiltForUnsavedOrder(): void
    {
        $order = Order::create();
        $fields = $order->getCMSFields();

        $this->assertNull(
            $fields->fieldByName('Root.Main.OrderAdminMain'),
            'No scaffold for an order that is not yet in the database.'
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

        // --- The Main scaffold is built in place of core's raw fields. ---
        $this->assertInstanceOf(GridLayoutField::class, $fields->fieldByName('Root.Main.OrderAdminMain'));
        $this->assertNull($fields->fieldByName('Root.Main.Status'), 'Core\'s raw Main fields are cleared.');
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

    public function testStatusBadgeTokenAndGlyph(): void
    {
        // The summary status badge maps the raw status to a cms-ui ss-badge token + a Lucide glyph.
        $order = Order::create();

        $order->Status = 'Processing';
        $this->assertSame('info', $order->OrderAdminStatusToken());
        $this->assertSame('cog', $order->OrderAdminStatusGlyph());

        $order->Status = 'AdminCancelled';
        $this->assertSame('danger', $order->OrderAdminStatusToken());
        $this->assertSame('ban', $order->OrderAdminStatusGlyph());

        $order->Status = 'Sent';
        $this->assertSame('success', $order->OrderAdminStatusToken());
        $this->assertSame('truck', $order->OrderAdminStatusGlyph());
    }

    public function testDerivedPaymentState(): void
    {
        $order = Order::create();

        // Nothing paid on a non-zero order => unpaid.
        $order->Total = 100;
        $this->assertSame('unpaid', $order->OrderAdminPaymentState());
        $this->assertSame('Unpaid', $order->OrderAdminPaymentLabel());
        $this->assertSame('danger', $order->OrderAdminPaymentToken());
        $this->assertSame(0, $order->OrderAdminPaidPercent());

        // A zero-total order has nothing outstanding => paid.
        $order->Total = 0;
        $this->assertSame('paid', $order->OrderAdminPaymentState());
        $this->assertSame(100, $order->OrderAdminPaidPercent());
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
        $this->assertSame('warning', $order->OrderAdminPaymentToken());
        $this->assertSame(40, $order->OrderAdminPaidPercent());
    }

    public function testDerivedFulfilmentState(): void
    {
        $order = Order::create();
        $this->assertSame('unfulfilled', $order->OrderAdminFulfilmentState());
        $this->assertSame('neutral', $order->OrderAdminFulfilmentClass());
        $this->assertSame('neutral', $order->OrderAdminFulfilmentToken());
        $this->assertSame('package', $order->OrderAdminFulfilmentGlyph());

        $order->Printed = '2026-10-12 10:00:00';
        $this->assertSame('printed', $order->OrderAdminFulfilmentState());
        $this->assertSame('sent', $order->OrderAdminFulfilmentClass());
        $this->assertSame('info', $order->OrderAdminFulfilmentToken());

        $order->Dispatched = '2026-10-12 11:00:00';
        $this->assertSame('dispatched', $order->OrderAdminFulfilmentState());
        $this->assertSame('complete', $order->OrderAdminFulfilmentClass());
        $this->assertSame('success', $order->OrderAdminFulfilmentToken());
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

    /**
     * Marking an order paid captures its manual payment (a bank transfer): the payment is complete, and core marks the order
     * paid with what follows a payment.
     */
    public function testMarkPaidCapturesTheManualPayment(): void
    {
        $order = $this->unpaidOrderWith('Manual');

        $message = $order->doOrderAdminMarkPaid();

        $this->assertSame('Captured', (string) Payment::get()->filter('OrderID', $order->ID)->first()->Status);
        $this->assertSame('Paid', (string) Order::get()->byID($order->ID)->Status);
        $this->assertStringContainsString('Paid', $message);
    }

    /**
     * Capturing an online payment would move money: it stays as it is, and the order is marked paid as before.
     */
    public function testMarkPaidLeavesOnlinePaymentsAlone(): void
    {
        $order = $this->unpaidOrderWith('Dummy');

        $order->doOrderAdminMarkPaid();

        $this->assertSame('Authorized', (string) Payment::get()->filter('OrderID', $order->ID)->first()->Status);
        $this->assertSame('Paid', (string) Order::get()->byID($order->ID)->Status);
    }

    private function unpaidOrderWith(string $gateway): Order
    {
        if (!extension_loaded('bcmath')) {
            $this->markTestSkipped('omnipay needs ext-bcmath');
        }
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual', 'Dummy']);
        Config::modify()->set(Email::class, 'admin_email', 'shop@example.com');
        $this->logInWithPermission('ADMIN');
        $order = $this->makeOrder();
        $order->Status = 'Unpaid';
        $order->write();
        $payment = Payment::create()->init($gateway, 253.95, 'USD');
        $payment->Status = 'Authorized';
        $payment->OrderID = $order->ID;
        $payment->write();

        return Order::get()->byID($order->ID);
    }

    public function testSetStatusValidChangesStatusAndLogs(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder(); // Processing

        $message = $order->doOrderAdminSetStatus(['OrderAdminManualStatus' => 'Complete']);
        $this->assertIsString($message);
        $this->assertSame('Complete', (string) Order::get()->byID($order->ID)->Status, 'The manual status is applied.');

        $log = OrderStatusLog::get()->filter('OrderID', $order->ID)->sort('ID', 'DESC')->first();
        $this->assertInstanceOf(OrderStatusLog::class, $log, 'A private status note is recorded.');
        $this->assertFalse((bool) $log->SentToCustomer, 'The manual override never emails the customer.');
    }

    public function testSetStatusRejectsUnknownValue(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();

        $order->doOrderAdminSetStatus(['OrderAdminManualStatus' => 'Totally invalid']);

        $this->assertSame('Processing', (string) Order::get()->byID($order->ID)->Status, 'An unknown status is rejected.');
    }

    public function testSetStatusRequiresPermission(): void
    {
        $plain = Member::create();
        $plain->Email = 'nostatus@example.test';
        $plain->write();
        $this->logInAs($plain);

        $order = $this->makeOrder();
        $order->doOrderAdminSetStatus(['OrderAdminManualStatus' => 'Complete']);

        $this->assertSame('Processing', (string) Order::get()->byID($order->ID)->Status, 'No status change without permission.');
    }

    public function testEachPinnedNoteGetsItsOwnPanel(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();

        $this->assertFalse(
            $this->hasNamedFieldPrefixed($order->getCMSFields(), 'OrderAdminPinnedNote'),
            'No pinned-note panel while nothing is pinned.'
        );

        $first = $this->pinnedLog($order, 'First pinned');
        $second = $this->pinnedLog($order, 'Second pinned');

        $fields = $order->getCMSFields();
        $this->assertTrue(
            $this->hasNamedField($fields, 'OrderAdminPinnedNote' . $first->ID),
            'The first pinned note has its own panel.'
        );
        $this->assertTrue(
            $this->hasNamedField($fields, 'OrderAdminPinnedNote' . $second->ID),
            'The second pinned note has its own separate panel.'
        );
    }

    private function pinnedLog(Order $order, string $note): OrderStatusLog
    {
        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->Note = $note;
        $log->Pinned = true;
        $log->write();

        return $log;
    }

    /**
     * Whether any field's name starts with the given prefix (the per-note pinned panels are named by log id).
     */
    private function hasNamedFieldPrefixed(iterable $fields, string $prefix): bool
    {
        foreach ($fields as $field) {
            if (str_starts_with((string) $field->getName(), $prefix)) {
                return true;
            }
            if ($field instanceof CompositeField && $this->hasNamedFieldPrefixed($field->getChildren(), $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recursively search a field container for a field with the given name (panels are nested in composites).
     */
    private function hasNamedField(iterable $fields, string $name): bool
    {
        foreach ($fields as $field) {
            if ($field->getName() === $name) {
                return true;
            }
            if ($field instanceof CompositeField && $this->hasNamedField($field->getChildren(), $name)) {
                return true;
            }
        }

        return false;
    }

    public function testPinnedFieldAddedToStatusLog(): void
    {
        // The OrderStatusLogExtension adds a Pinned flag the Activity feed toggles.
        $this->assertTrue(
            OrderStatusLog::has_extension(\SilverShop\OrderAdmin\Extension\OrderStatusLogExtension::class),
            'OrderStatusLogExtension is applied.'
        );

        $order = $this->makeOrder();
        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->Pinned = true;
        $log->write();

        $this->assertTrue((bool) OrderStatusLog::get()->byID($log->ID)->Pinned, 'Pinned persists.');
    }

    public function testAddNoteWritesPrivateLogAuthoredByMember(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $memberId = (int) \SilverStripe\Security\Security::getCurrentUser()->ID;
        $order = $this->makeOrder();

        $message = $order->doOrderAdminAddNote([
            'OrderAdminNewNote' => 'Hold until the 17th.',
            'OrderAdminNoteVisible' => 'private',
        ]);
        $this->assertIsString($message);

        $log = OrderStatusLog::get()->filter('OrderID', $order->ID)->sort('ID', 'DESC')->first();
        $this->assertInstanceOf(OrderStatusLog::class, $log);
        $this->assertSame('Hold until the 17th.', (string) $log->Note);
        $this->assertFalse((bool) $log->VisibleToCustomer, 'A private note is not customer-visible.');
        $this->assertFalse((bool) $log->SentToCustomer, 'A note never emails the customer.');
        $this->assertFalse((bool) $log->Pinned, 'A new note is not pinned.');
        $this->assertSame($memberId, (int) $log->AuthorID, 'The note is authored by the current member.');
    }

    public function testAddNoteCustomerVisible(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();

        $order->doOrderAdminAddNote(['OrderAdminNewNote' => 'Thanks for your order!', 'OrderAdminNoteVisible' => 'customer']);

        $log = OrderStatusLog::get()->filter('OrderID', $order->ID)->sort('ID', 'DESC')->first();
        $this->assertTrue((bool) $log->VisibleToCustomer, 'A customer note is flagged visible.');
        $this->assertFalse((bool) $log->SentToCustomer, 'Marking visible does not email the customer.');
    }

    public function testAddNoteEmptyIsNoOp(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();
        $before = OrderStatusLog::get()->filter('OrderID', $order->ID)->count();

        $message = $order->doOrderAdminAddNote(['OrderAdminNewNote' => '   ']);

        $this->assertIsString($message);
        $this->assertSame($before, OrderStatusLog::get()->filter('OrderID', $order->ID)->count(), 'An empty note writes nothing.');
    }

    public function testAddNoteRequiresPermission(): void
    {
        $plain = Member::create();
        $plain->Email = 'nonote@example.test';
        $plain->write();
        $this->logInAs($plain);

        $order = $this->makeOrder();
        $order->doOrderAdminAddNote(['OrderAdminNewNote' => 'Sneaky.']);

        $this->assertSame(0, OrderStatusLog::get()->filter(['OrderID' => $order->ID, 'Note' => 'Sneaky.'])->count(), 'No note without permission.');
    }

    public function testTogglePinFlipsFlagForOwnLog(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();

        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->Note = 'Pin me';
        $log->write();

        $order->doOrderAdminTogglePin(['OrderAdminPinId' => $log->ID]);
        $this->assertTrue((bool) OrderStatusLog::get()->byID($log->ID)->Pinned, 'First toggle pins.');

        $order->doOrderAdminTogglePin(['OrderAdminPinId' => $log->ID]);
        $this->assertFalse((bool) OrderStatusLog::get()->byID($log->ID)->Pinned, 'Second toggle unpins.');
    }

    public function testTogglePinRejectsForeignLog(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();
        $other = $this->makeOrder();

        $log = OrderStatusLog::create();
        $log->OrderID = $other->ID;
        $log->write();

        $order->doOrderAdminTogglePin(['OrderAdminPinId' => $log->ID]);

        $this->assertFalse((bool) OrderStatusLog::get()->byID($log->ID)->Pinned, 'A log on another order is not toggled.');
    }

    public function testTogglePinRequiresPermission(): void
    {
        $order = $this->makeOrder();
        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->write();

        $plain = Member::create();
        $plain->Email = 'nopin@example.test';
        $plain->write();
        $this->logInAs($plain);

        $order->doOrderAdminTogglePin(['OrderAdminPinId' => $log->ID]);

        $this->assertFalse((bool) OrderStatusLog::get()->byID($log->ID)->Pinned, 'No pin without permission.');
    }

    public function testAddressEditFieldWiredForManager(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');

        $order = $this->makeOrder();
        $order->ShippingAddressID = $this->shippingAddress()->ID;
        $order->write();

        $edit = $order->getCMSFields()->dataFieldByName('OrderAdminShippingAddressEdit');

        $this->assertInstanceOf(HasOneButtonField::class, $edit, 'A manager gets the clone-on-write edit field.');
        $this->assertSame('ShippingAddress', $edit->getRelation());

        $detailForm = $edit->getConfig()->getComponentByType(GridFieldDetailForm::class);
        $this->assertInstanceOf(GridFieldDetailForm::class, $detailForm);
        $this->assertSame(
            OrderAddressItemRequest::class,
            $detailForm->getItemRequestClass(),
            'Saves route through the clone-on-write item request.'
        );
    }

    public function testAddressEditFieldHiddenWithoutPermission(): void
    {
        $plain = Member::create();
        $plain->Email = 'plain-address@example.test';
        $plain->write();
        $this->logInAs($plain);

        $order = $this->makeOrder();
        $order->ShippingAddressID = $this->shippingAddress()->ID;
        $order->write();

        $this->assertNull(
            $order->getCMSFields()->dataFieldByName('OrderAdminShippingAddressEdit'),
            'Without SHOP_MANAGE_ORDERS there is no edit affordance.'
        );
    }

    private function shippingAddress(): Address
    {
        $address = Address::create();
        $address->Address = '350 Fifth Avenue';
        $address->City = 'New York';
        $address->State = 'NY';
        $address->PostalCode = '10118';
        $address->Country = 'US';
        $address->write();

        return $address;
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
