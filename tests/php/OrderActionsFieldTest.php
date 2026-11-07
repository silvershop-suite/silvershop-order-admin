<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderActionsField;
use SilverStripe\Dev\SapphireTest;

class OrderActionsFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testPrimaryActionsAreStateAware(): void
    {
        $unpaid = $this->order('Unpaid');
        $actions = OrderActionsField::create('Actions', $unpaid)->getPrimaryActions();
        $this->assertCount(2, $actions, 'Unpaid offers mark-paid + mark-processing.');
        $this->assertSame('doOrderAdminMarkPaid', (string) $actions->first()->ActionName, 'Mark-as-paid is the primary step.');
        $this->assertTrue((bool) $actions->first()->Primary);

        $processing = $this->order('Processing');
        $procActions = OrderActionsField::create('Actions', $processing)->getPrimaryActions();
        $this->assertCount(1, $procActions);
        $this->assertSame('doOrderAdminMarkSent', (string) $procActions->first()->ActionName);

        $sent = $this->order('Sent');
        $this->assertFalse(
            OrderActionsField::create('Actions', $sent)->getHasPrimaryActions(),
            'A sent order has no further guided forward step.'
        );
    }

    public function testCancelAvailableUnlessAlreadyCancelled(): void
    {
        $this->assertTrue(OrderActionsField::create('A', $this->order('Processing'))->getCanCancel());
        $this->assertFalse(OrderActionsField::create('A', $this->order('AdminCancelled'))->getCanCancel());
    }

    public function testStatusOptionsPreselectCurrent(): void
    {
        $options = OrderActionsField::create('A', $this->order('Paid'))->getStatusOptions();
        $selected = array_values(array_filter(
            $options->toArray(),
            fn ($o) => (bool) $o->Selected
        ));
        $this->assertCount(1, $selected, 'Exactly one option is selected.');
        $this->assertSame('Paid', (string) $selected[0]->Value, 'The current status is pre-selected.');
    }

    public function testDocumentLinksGuardedOffWithoutModules(): void
    {
        // invoicing / shipping-labels are absent here, so there are no document links (only the always-on
        // refund entry point, which the template renders directly).
        $field = OrderActionsField::create('A', $this->order('Processing'));
        $this->assertFalse($field->getHasDocumentLinks());
        $this->assertCount(0, $field->getDocumentLinks());
    }

    public function testRendersActionAndRefundControls(): void
    {
        $html = (string) OrderActionsField::create('A', $this->order('Processing'))->Field();

        $this->assertStringContainsString('action_doCustomAction[doOrderAdminMarkSent]', $html, 'Guided status button present.');
        $this->assertStringContainsString('action_doCustomAction[doOrderAdminSetStatus]', $html, 'Manual-status Set button present.');
        $this->assertStringContainsString('name="OrderAdminManualStatus"', $html, 'Manual-status select present.');
        $this->assertStringContainsString('action_doCustomAction[doOrderAdminCancel]', $html, 'Cancel button present.');
        $this->assertStringContainsString('data-oa-tab="Payments"', $html, 'Refund links to the Payments tab.');
    }

    private function order(string $status): Order
    {
        $order = Order::create();
        $order->Status = $status;
        $order->write();

        return $order;
    }
}
