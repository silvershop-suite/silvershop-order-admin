<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Extension;

use SilverShop\CmsUi\Forms\GridFieldFilterForm;
use SilverShop\Model\Order;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Forms\GridField\GridFieldFilterHeader;

/**
 * Orders OVERVIEW/list enhancements for {@link \SilverShop\Admin\OrdersAdmin} — the companion to this
 * module's single-order edit screen. Two changes to the Orders GridField, both built on cms-ui primitives
 * (a hard dependency of this module):
 *
 *  - The native collapsed search foldout ({@link GridFieldFilterHeader}, the search-icon that expands a
 *    React panel) is replaced with cms-ui's {@link GridFieldFilterForm} — an always-visible filter bar
 *    across the top of the list (Reference / Name / Email / Status, scaffolded from Order's
 *    `searchable_fields`). Same inherited filter engine, no custom JS.
 *  - The status column renders as colour-coded {@link \SilverShop\CmsUi\Extensions\GridFieldStatusExtension}
 *    badges, and unpaid / cancelled rows get a subtle tint — both keyed off the raw `Status` enum and using
 *    the SAME status→token map as the edit screen's summary badge ({@link OrderAdminExtension::STATUS_TOKENS}),
 *    so the list and the detail screen stay visually consistent.
 *
 * Additive and guarded: it only touches the Order list (a no-op on the OrderStatusLog model and when the
 * GridField is absent). Applied to OrdersAdmin via this module's `_config`.
 *
 * @extends Extension<\SilverStripe\Admin\ModelAdmin>
 */
class OrdersAdminExtension extends Extension
{
    /**
     * Statuses whose rows get a subtle attention tint — unpaid (awaiting payment) and cancelled. The
     * status column itself is badged for EVERY status (via {@link OrderAdminExtension::STATUS_TOKENS}); this
     * narrower map drives only the row tint, so the list highlights what needs attention instead of
     * colouring every row.
     *
     * @var array<string, string>
     */
    private const ROW_ATTENTION_TOKENS = [
        'Unpaid' => 'warning',
        'AdminCancelled' => 'danger',
        'MemberCancelled' => 'danger',
    ];

    public function updateEditForm(Form $form): void
    {
        // The Order GridField's name is the sanitised class name (backslashes → dashes). When the
        // OrderStatusLog model is being viewed the Order grid isn't on the form, so this simply no-ops.
        $gridField = $form->Fields()->dataFieldByName(str_replace('\\', '-', Order::class));
        if (!$gridField instanceof GridField) {
            return;
        }

        $config = $gridField->getConfig();

        // Always-visible filter bar on top, replacing the native collapsed search foldout.
        $config->removeComponentsByType(GridFieldFilterHeader::class);
        $config->addComponent(
            GridFieldFilterForm::create()
                ->setColumnSpans([
                    'Reference' => 4,
                    'Name' => 4,
                    'Email' => 4,
                    'DateFrom' => 3,
                    'DateTo' => 3,
                    'Status' => 3,
                ])
                // Reset/Search sit inline bottom-right next to Status (row 2 = 3+3+3+3), saving a row.
                ->setActionsSpan(3),
            GridFieldDataColumns::class
        );

        // Colour-code the status column (every status) + tint the attention rows, keyed off the raw Status
        // enum and reusing the edit screen's canonical status→token map.
        $gridField->addStatusBadges('StatusI18N', OrderAdminExtension::STATUS_TOKENS, 'Status');
        $gridField->colorRowsByStatus('Status', self::ROW_ATTENTION_TOKENS);
        $gridField->hideStatusFlags();
    }
}
