<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\OrderItem;
use SilverStripe\Dev\TestOnly;

/**
 * An order line without a product behind it, for rendering the line-items panel in {@link OrderLineItemsFieldTest}.
 */
class TestOrderItem extends OrderItem implements TestOnly
{
    private static string $table_name = 'SilverShopOrderAdmin_TestOrderItem';

    public function Buyable()
    {
        return null;
    }

    public function TableTitle()
    {
        return 'Reep met opschrift';
    }
}
