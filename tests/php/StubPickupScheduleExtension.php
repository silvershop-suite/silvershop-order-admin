<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stand-in for click-and-collect and delivery-scheduling in {@link OrderFulfilmentFieldTest}: the methods those
 * modules add to an order, driven by the static values below.
 *
 * @extends Extension<Order>
 */
class StubPickupScheduleExtension extends Extension implements TestOnly
{
    public static bool $pickup = false;

    public static string $state = 'awaiting';

    public static string $window = '';

    public function IsPickup(): bool
    {
        return self::$pickup;
    }

    public function PickupLocationSummary(): string
    {
        return '<strong>Voorstraat</strong><br>Voorstraat 10, 2611 JJ Delft';
    }

    public function PickupFulfilmentState(): string
    {
        return self::$state;
    }

    public function HasSchedule(): bool
    {
        return self::$window !== '';
    }

    public function SelectedWindowSummary(): string
    {
        return self::$window;
    }
}
