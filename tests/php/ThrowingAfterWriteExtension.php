<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use RuntimeException;
use SilverStripe\Core\Extension;
use SilverStripe\Omnipay\Model\Payment;

/**
 * Test double for {@link OrderPaymentActionsTest}: throws from onAfterWrite once a payment reaches Refunded,
 * standing in for a real post-write side effect (e.g. the customer status-notification email) that fails on an
 * order with no address — so the test can prove the action still reports success when the money has moved.
 *
 * @extends Extension<Payment>
 */
class ThrowingAfterWriteExtension extends Extension
{
    public function onAfterWrite(): void
    {
        if ((string) $this->getOwner()->Status === 'Refunded') {
            throw new RuntimeException('simulated follow-up (notification) failure');
        }
    }
}
