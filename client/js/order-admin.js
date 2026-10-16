/* silvershop/order-admin — admin behaviour, scoped to the Orders CMS section.
 *
 * Vanilla jQuery.entwine (always present in the SilverStripe admin) — NO React (per the plan). It:
 *   - tints the scaffolded Status dropdown to match the selected status, and
 *   - keeps the summary-header status pill (colour + label) in sync with the pending selection, so the
 *     admin sees their choice reflected before saving; and
 *   - makes the payment-summary card collapsible.
 *
 * Everything degrades gracefully: if jQuery/entwine is unavailable the form still works unchanged, and
 * every selector is a module-owned .ssoa-* hook so nothing else in the CMS is touched.
 */
(function (global) {
    'use strict';

    var $ = global.jQuery;
    if (!$ || !$.entwine) {
        return;
    }

    // Order status => colour key. Mirrors OrderAdminExtension::STATUS_CLASSES.
    var STATUS = {
        Unpaid: 'unpaid',
        Paid: 'paid',
        Processing: 'processing',
        Sent: 'sent',
        Complete: 'complete',
        AdminCancelled: 'cancelled',
        MemberCancelled: 'cancelled',
        Cart: 'neutral'
    };
    var SELECT_COLOURS = ['unpaid', 'paid', 'complete', 'processing', 'sent', 'cancelled', 'neutral'];
    var PILL_COLOURS = ['paid', 'complete', 'partial', 'unpaid', 'processing', 'sent', 'cancelled', 'neutral'];

    $.entwine('ss.ssoa', function ($) {
        $('select.ssoa-status-select, .ssoa-status-select select').entwine({
            onmatch: function () {
                this.ssoaApplyStatus();
                this._super();
            },
            onunmatch: function () {
                this._super();
            },
            onchange: function () {
                this.ssoaApplyStatus();
            },
            ssoaApplyStatus: function () {
                var select = this;
                var value = select.val();
                var key = STATUS[value] || 'neutral';

                // Tint the select itself and its field holder (CSS covers both).
                var holder = select.closest('.ssoa-status-select');
                var targets = holder.length ? select.add(holder) : select;
                SELECT_COLOURS.forEach(function (colour) {
                    targets.removeClass('ssoa-status--' + colour);
                });
                targets.addClass('ssoa-status--' + key);

                // Keep the summary-header status pill in sync with the pending selection.
                var pill = $('.ssoa-summary .ssoa-pill--status');
                if (pill.length) {
                    PILL_COLOURS.forEach(function (colour) {
                        pill.removeClass('ssoa-pill--' + colour);
                    });
                    pill.addClass('ssoa-pill--' + key);
                    pill.find('.ssoa-pill__val').text(select.find('option:selected').text());
                }
            }
        });

        // Collapsible payment-summary card.
        $('.ssoa-paysummary__head').entwine({
            onclick: function () {
                this.closest('.ssoa-paysummary').toggleClass('is-collapsed');
            }
        });
    });
})(window);
