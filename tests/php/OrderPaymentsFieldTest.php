<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderPaymentsField;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Omnipay\Model\Payment;

class OrderPaymentsFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testHasPaymentsAndCountLabel(): void
    {
        $order = $this->makeOrder();
        $this->assertFalse(OrderPaymentsField::create('P', $order)->getHasPayments());

        $this->addPayment($order, 'Captured', 100.0);
        $field = OrderPaymentsField::create('P', $order);

        $this->assertTrue($field->getHasPayments());
        $this->assertStringContainsString('1 payment', $field->getCountLabel());
    }

    public function testPaymentRowCarriesGatewayStatusAmountAndTint(): void
    {
        $order = $this->makeOrder();
        $this->addPayment($order, 'Captured', 100.0);

        $rows = OrderPaymentsField::create('P', $order)->getPayments();
        $this->assertCount(1, $rows);

        $row = $rows->first();
        $this->assertSame('Captured', $row->StatusLabel);
        $this->assertSame('success', $row->BadgeToken);
        $this->assertSame('ss-grid-row--success', $row->RowClass);
        $this->assertTrue((bool) $row->Refundable, 'A captured payment is refundable.');
        $this->assertNotSame('', (string) $row->MoneyNice, 'The amount is formatted.');
    }

    /**
     * @dataProvider statusTokens
     */
    public function testStatusMapsToBadgeTokenAndLabel(
        string $status,
        string $token,
        bool $refundable,
        string $label
    ): void {
        $order = $this->makeOrder();
        $this->addPayment($order, $status, 10.0);

        $row = OrderPaymentsField::create('P', $order)->getPayments()->first();
        $this->assertSame($token, $row->BadgeToken, "$status should map to $token");
        $this->assertSame($refundable, (bool) $row->Refundable);
        $this->assertSame($label, (string) $row->StatusLabel, "$status should render as a human label");
    }

    public static function statusTokens(): array
    {
        return [
            // status, badge token, refundable, localised label (en)
            ['Captured', 'success', true, 'Captured'],
            ['Authorized', 'info', false, 'Authorized'],
            ['CardCreated', 'info', false, 'Card saved'],
            ['Refunded', 'neutral', false, 'Refunded'],
            ['Void', 'danger', false, 'Void'],
            ['Created', 'neutral', false, 'Created'],
            ['PendingCapture', 'warning', false, 'Pending capture'],
            ['PendingAuthorization', 'warning', false, 'Pending authorization'],
        ];
    }

    public function testRendersHeadSummaryAndEmptyState(): void
    {
        $order = $this->makeOrder();
        $html = (string) OrderPaymentsField::create('P', $order)->Field();

        $this->assertStringContainsString('Payments', $html);
        $this->assertStringContainsString('oa-paysum', $html, 'The functional payment-summary strip is included.');
        $this->assertStringContainsString('No payments yet', $html, 'Empty state is shown with no payments.');
        $this->assertSame($order->ID, OrderPaymentsField::create('P', $order)->getOrder()->ID);
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }

    private function addPayment(Order $order, string $status, float $amount): void
    {
        $payment = Payment::create()->init('Manual', $amount, 'EUR');
        $payment->OrderID = $order->ID;
        $payment->Status = $status;
        $payment->write();
    }
}
