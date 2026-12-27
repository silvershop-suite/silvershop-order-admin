<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Adds a row under every line, as a module like silvershop-suite/courses does with the attendees of a booking.
 *
 * @extends Extension<\SilverShop\Model\OrderItem>
 */
class StubLineDetailsExtension extends Extension implements TestOnly
{
    public function updateOrderAdminLineDetails(ArrayList $details): void
    {
        $details->push(ArrayData::create(['Label' => 'Attendee 1', 'Value' => 'Anna <anna@example.com>']));
    }
}
