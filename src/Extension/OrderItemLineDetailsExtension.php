<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use SilverStripe\Core\Extension;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Applied to {@link \SilverShop\Model\OrderItem}. Lets any module put rows under a line on the order screen, as label and
 * value, through `updateOrderAdminLineDetails(ArrayList $details)`: silvershop-suite/courses adds the attendees of a
 * booking, for instance. Nothing is shown when no module adds anything.
 *
 * @extends Extension<\SilverShop\Model\OrderItem>
 */
class OrderItemLineDetailsExtension extends Extension
{
    /**
     * @return ArrayList<ArrayData>
     */
    public function OrderAdminLineDetails(): ArrayList
    {
        $details = ArrayList::create();
        $this->getOwner()->extend('updateOrderAdminLineDetails', $details);

        return $details;
    }
}
