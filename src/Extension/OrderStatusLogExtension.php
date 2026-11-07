<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\FieldType\DBBoolean;

/**
 * Adds a `Pinned` flag to {@link \SilverShop\Model\OrderStatusLog} so an admin can pin a timeline entry to the
 * top of the order's Activity feed (and surface it in the Pinned-note panel). Purely additive — the flag is
 * toggled from the Activity panel ({@link OrderAdminExtension::doOrderAdminTogglePin()}).
 *
 * @property bool $Pinned
 * @extends Extension<\SilverShop\Model\OrderStatusLog>
 */
class OrderStatusLogExtension extends Extension
{
    /**
     * @var array<string,string>
     */
    private static array $db = [
        'Pinned' => DBBoolean::class,
    ];
}
