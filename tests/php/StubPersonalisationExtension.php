<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\OrderItem;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Stand-in for personalisation in {@link OrderLineItemsFieldTest}: every line carries one personal text.
 *
 * @extends Extension<OrderItem>
 */
class StubPersonalisationExtension extends Extension implements TestOnly
{
    public function getIsPersonalised(): bool
    {
        return true;
    }

    public function PersonalisationSummary(): ArrayList
    {
        return ArrayList::create([ArrayData::create(['Label' => 'Opschrift', 'Value' => 'Voor <oma>'])]);
    }
}
