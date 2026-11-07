<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderStatusStepperField;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\Omnipay\Model\Payment;

class OrderStatusStepperFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testStepStatesForProcessingOrder(): void
    {
        // Processing (index 2): Placed/Paid done, Processing done+current, Sent next, Complete todo.
        $field = $this->field('Processing');
        $steps = $field->getSteps()->toArray();

        $this->assertCount(5, $steps);
        $this->assertStringContainsString('oa-step--done', (string) $steps[0]->StateClass, 'Placed is done.');
        $this->assertStringContainsString('oa-step--done', (string) $steps[1]->StateClass, 'Paid is done.');

        $processing = $steps[2];
        $this->assertStringContainsString('oa-step--current', (string) $processing->StateClass);
        $this->assertStringContainsString('oa-step--done', (string) $processing->StateClass);
        $this->assertSame('check', (string) $processing->Glyph, 'A reached step shows the check glyph.');
        $this->assertSame('current status', (string) $processing->MetaNote);

        $sent = $steps[3];
        $this->assertStringContainsString('oa-step--next', (string) $sent->StateClass);
        $this->assertSame('truck', (string) $sent->Glyph, 'An upcoming step shows its own glyph.');
        $this->assertSame('next step', (string) $sent->MetaNote);

        $this->assertStringContainsString('oa-step--todo', (string) $steps[4]->StateClass, 'Complete is still to do.');
    }

    public function testStepCountMatchesStatus(): void
    {
        $this->assertSame('2 of 5 · next: Processing', $this->field('Paid')->getStepCount());
        $this->assertSame('3 of 5 · next: Sent', $this->field('Processing')->getStepCount());
        $this->assertSame('5 of 5', $this->field('Complete')->getStepCount(), 'The final step has no "next".');
    }

    public function testCancelledFreezesAtReachedMilestone(): void
    {
        // A cancelled order has no stored pre-cancel status, so it freezes at the furthest dated milestone
        // (here: Paid) and the later steps render as off-path.
        $order = $this->makeOrder('AdminCancelled');
        $order->Paid = '2026-10-11 14:33:00';
        $order->write();

        $field = OrderStatusStepperField::create('S', $order);
        $steps = $field->getSteps()->toArray();

        $this->assertStringContainsString('oa-step--done', (string) $steps[1]->StateClass, 'Paid stays done.');
        $this->assertStringContainsString('oa-step--off', (string) $steps[3]->StateClass, 'Later steps go off-path.');
        $this->assertStringContainsString('cancelled after', $field->getStepCount());
    }

    public function testRendersDateAndMarkup(): void
    {
        $order = $this->makeOrder('Paid');
        $order->Placed = '2026-10-11 14:32:00';
        $order->write();

        $html = (string) OrderStatusStepperField::create('S', $order)->Field();

        $this->assertStringContainsString('oa-steps', $html);
        $this->assertStringContainsString('11 Oct, 14:32', $html, 'The Placed date is rendered from the order.');
        $this->assertStringContainsString('ss-icon-check', $html);
    }

    public function testPaidStepNamesTheGateway(): void
    {
        // The Paid step appends the captured payment's gateway, e.g. "… · Manual".
        $order = $this->makeOrder('Paid');

        $payment = Payment::create()->init('Manual', 40, 'USD');
        $payment->Status = 'Captured';
        $payment->write();
        $order->Payments()->add($payment);

        $paid = OrderStatusStepperField::create('S', $order)->getSteps()->toArray()[1];

        $this->assertStringContainsString(
            GatewayInfo::niceTitle('Manual'),
            (string) $paid->MetaDate,
            'The Paid step shows the gateway it was captured through.'
        );
    }

    private function field(string $status): OrderStatusStepperField
    {
        return OrderStatusStepperField::create('S', $this->makeOrder($status));
    }

    private function makeOrder(string $status): Order
    {
        $order = Order::create();
        $order->FirstName = 'Famke';
        $order->Surname = 'de Vries';
        $order->Email = 'famke.devries@example.nl';
        $order->Status = $status;
        $order->write();

        return $order;
    }
}
