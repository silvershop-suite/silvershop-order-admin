<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use SilverShop\Admin\OrdersAdmin;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Injects the order-admin stylesheet and behaviour script, scoped to the Orders section of the CMS only.
 *
 * Both assets are loaded inline (rather than via a published asset path) so a symlinked path-repo install
 * on a dev site serves them reliably, and they are only emitted while the active controller is
 * {@link OrdersAdmin}, so nothing leaks into the rest of the CMS. All CSS rules are additionally scoped
 * under the `.ssoa-*` wrappers the module's templates/fields render, and the JS only touches those same
 * elements. The script is vanilla / jQuery.entwine (available in the admin) — no React (per the plan).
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

        $css = $this->asset('client/css/order-admin.css');
        if ($css !== '') {
            Requirements::customCSS($css, 'silvershop-order-admin');
        }

        $js = $this->asset('client/js/order-admin.js');
        if ($js !== '') {
            Requirements::customScript($js, 'silvershop-order-admin');
        }
    }

    private function asset(string $relativePath): string
    {
        $path = realpath(__DIR__ . '/../../' . $relativePath);
        if ($path === false || !is_file($path)) {
            return '';
        }

        $contents = file_get_contents($path);

        return $contents === false ? '' : $contents;
    }
}
