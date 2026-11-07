<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\GridField\OrderPaymentActions;
use SilverStripe\Control\Controller;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Omnipay\Model\Payment;

class OrderPaymentActionsTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testRefundButtonShownForCapturedPaymentWithPermission(): void
    {
        $this->logInWithPermission('ADMIN');
        $order = $this->makeOrder();
        $payment = $this->addPayment($order, 'Captured', 100.0);

        $html = $this->columnHtml($order, $payment);
        $this->assertStringContainsString('refundpayment', $html, 'A captured payment shows the Refund action.');
        $this->assertStringContainsString('data-oa-confirm', $html, 'The action asks for confirmation.');
        $this->assertStringNotContainsString('capturepayment', $html, 'A captured payment is not capturable.');
    }

    public function testNoActionsForCreatedPayment(): void
    {
        $this->logInWithPermission('ADMIN');
        $order = $this->makeOrder();
        $payment = $this->addPayment($order, 'Created', 100.0);

        $html = $this->columnHtml($order, $payment);
        $this->assertStringNotContainsString('refundpayment', $html);
        $this->assertStringNotContainsString('voidpayment', $html);
    }

    public function testNoRefundButtonWithoutPermission(): void
    {
        // A member who can reach the CMS but lacks REFUND_PAYMENTS.
        $this->logInWithPermission('CMS_ACCESS_LeftAndMain');
        $order = $this->makeOrder();
        $payment = $this->addPayment($order, 'Captured', 100.0);

        $html = $this->columnHtml($order, $payment);
        $this->assertStringNotContainsString('refundpayment', $html, 'No REFUND_PAYMENTS permission → no button.');
    }

    public function testHandleRefundProcessesThroughOmnipay(): void
    {
        $this->logInWithPermission('ADMIN');
        $order = $this->makeOrder();
        $payment = $this->addPayment($order, 'Captured', 100.0);

        $grid = $this->gridFieldFor($order);
        (OrderPaymentActions::create())->handleAction($grid, 'refundpayment', ['RecordID' => $payment->ID], []);

        $payment = Payment::get()->byID($payment->ID);
        $this->assertNotSame('Captured', $payment->Status, 'The refund was processed (status advanced).');
        $this->assertContains($payment->Status, ['Refunded', 'PendingRefund']);
    }

    public function testHandleRefundDeniedWithoutPermissionLeavesStatus(): void
    {
        $this->logInWithPermission('CMS_ACCESS_LeftAndMain');
        $order = $this->makeOrder();
        $payment = $this->addPayment($order, 'Captured', 100.0);

        $grid = $this->gridFieldFor($order);
        (OrderPaymentActions::create())->handleAction($grid, 'refundpayment', ['RecordID' => $payment->ID], []);

        $payment = Payment::get()->byID($payment->ID);
        $this->assertSame('Captured', $payment->Status, 'No permission → the money is untouched.');
    }

    public function testHandleRefundOnWrongStatusIsNoop(): void
    {
        $this->logInWithPermission('ADMIN');
        $order = $this->makeOrder();
        $payment = $this->addPayment($order, 'Created', 100.0); // not Captured → not refundable

        $grid = $this->gridFieldFor($order);
        (OrderPaymentActions::create())->handleAction($grid, 'refundpayment', ['RecordID' => $payment->ID], []);

        $payment = Payment::get()->byID($payment->ID);
        $this->assertSame('Created', $payment->Status, 'A non-captured payment cannot be refunded.');
    }

    public function testActionSucceedsWhenAPostWriteSideEffectThrows(): void
    {
        // Simulate a follow-up hook (like the customer status-notification email on an order with no
        // address) that throws AFTER the gateway has committed the new status.
        $this->logInWithPermission('ADMIN');
        Payment::add_extension(ThrowingAfterWriteExtension::class);

        try {
            $order = $this->makeOrder();
            $payment = $this->addPayment($order, 'Captured', 100.0);
            $grid = $this->gridFieldFor($order);

            // The refund commits Status=Refunded, then the extension throws. handleAction must treat this as a
            // success (the money moved) — not re-throw and not report a failed refund.
            OrderPaymentActions::create()->handleAction($grid, 'refundpayment', ['RecordID' => $payment->ID], []);

            $fresh = Payment::get()->byID($payment->ID);
            $this->assertSame('Refunded', $fresh->Status, 'The refund committed despite the follow-up failure.');
        } finally {
            Payment::remove_extension(ThrowingAfterWriteExtension::class);
        }
    }

    private function columnHtml(Order $order, Payment $payment): string
    {
        return (string) (OrderPaymentActions::create())
            ->getColumnContent($this->gridFieldFor($order), $payment, 'OrderPaymentActions');
    }

    private function gridFieldFor(Order $order): GridField
    {
        $grid = GridField::create(
            'OrderPaymentManagement',
            'Payments',
            $order->Payments(),
            GridFieldConfig::create()
                ->addComponent(GridFieldDataColumns::create())
                ->addComponent(OrderPaymentActions::create())
        );
        // A form gives GridField_FormAction a context to render its buttons.
        $form = Form::create(Controller::curr(), 'EditForm', FieldList::create($grid), FieldList::create());
        $grid->setForm($form);

        return $grid;
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }

    private function addPayment(Order $order, string $status, float $amount): Payment
    {
        $payment = Payment::create()->init('Manual', $amount, 'EUR');
        $payment->OrderID = $order->ID;
        $payment->Status = $status;
        $payment->write();

        return $payment;
    }
}
