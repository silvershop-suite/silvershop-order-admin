<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Security;

use SilverStripe\Security\PermissionProvider;

/**
 * Declares the dedicated SHOP_MANAGE_ORDERS permission (decision Q8, 2026-10-16) that gates the status
 * quick-change and the (later) destructive / financial quick actions. It is discovered automatically by
 * the framework via the {@link PermissionProvider} interface — no YAML registration is required.
 *
 * {@link SilverShop\OrderAdmin\Extension\OrderAdminExtension::canManageOrders()} checks this permission
 * and falls back to CMS edit access to the Orders admin, so the feature works out of the box while still
 * being assignable to a specific group.
 */
class OrderAdminPermissionProvider implements PermissionProvider
{
    public const MANAGE_ORDERS = 'SHOP_MANAGE_ORDERS';

    /**
     * @return array<string, array<string, mixed>>
     */
    public function providePermissions(): array
    {
        return [
            self::MANAGE_ORDERS => [
                'name' => _t(
                    self::class . '.MANAGE_ORDERS',
                    'Manage orders (status changes, fulfilment, addresses & notes)'
                ),
                'category' => _t(self::class . '.CATEGORY', 'Shop'),
                'help' => _t(
                    self::class . '.MANAGE_ORDERS_HELP',
                    'Allow changing an order\'s status via the guided quick-change actions.'
                ),
                'sort' => 50,
            ],
        ];
    }
}
