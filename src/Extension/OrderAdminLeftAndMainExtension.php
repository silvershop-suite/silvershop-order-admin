<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use SilverShop\Admin\OrdersAdmin;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Injects the order-admin stylesheet, scoped to the Orders section of the CMS only.
 *
 * The CSS is loaded inline (rather than via a published asset path) so a symlinked path-repo install on
 * a dev site serves it reliably, and it is only emitted while the active controller is
 * {@link OrdersAdmin}, so it never leaks into the rest of the CMS. All rules in the stylesheet are
 * additionally scoped under the `.ssoa-summary` wrapper the summary-header template renders.
 *
 * @extends Extension<LeftAndMain>
 */
class OrderAdminLeftAndMainExtension extends Extension
{
    protected function onAfterInit(): void
    {
        if (!$this->getOwner() instanceof OrdersAdmin) {
            return;
        }

        $css = $this->stylesheet();
        if ($css !== '') {
            Requirements::customCSS($css, 'silvershop-order-admin');
        }
    }

    private function stylesheet(): string
    {
        $path = realpath(__DIR__ . '/../../client/css/order-admin.css');
        if ($path === false || !is_file($path)) {
            return '';
        }

        $contents = file_get_contents($path);

        return $contents === false ? '' : $contents;
    }
}
