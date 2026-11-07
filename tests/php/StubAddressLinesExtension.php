<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Address;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FormField;

/**
 * Stand-in for the address-formats module's extension in {@link OrderAddressFieldTest}: proves the
 * `updateAddressLines` seam lets an outside module rewrite the address lines.
 *
 * @extends Extension<FormField>
 */
class StubAddressLinesExtension extends Extension
{
    /**
     * @param list<string> $lines
     */
    public function updateAddressLines(array &$lines, Address $address): void
    {
        $lines = ['REWRITTEN BY EXTENSION'];
    }
}
