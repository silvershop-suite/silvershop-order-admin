/* silvershop-suite/order-admin — admin behaviour, scoped to the Orders CMS section.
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

    // --- Tab jump (no jQuery needed) ---------------------------------------------------------------
    // A content control with data-oa-tab="Adjustments" switches the order edit form to Root.Adjustments.
    // A CMS tab can only be activated by the tabset's own primary nav link (a bare "#Root_X" href is
    // rewritten to the storefront by the admin's <base href>, and a hash change alone does NOT switch an
    // already-loaded tabset), so we delegate the click to that native nav link, which owns the behaviour.
    // Delegated on document so it survives the admin's PJAX panel swaps.
    global.document.addEventListener('click', function (e) {
        var trigger = e.target.closest && e.target.closest('[data-oa-tab]');
        if (!trigger) {
            return;
        }
        e.preventDefault();
        var tab = trigger.getAttribute('data-oa-tab');
        if (!tab) {
            return;
        }
        var nav = global.document.querySelector(
            '.cms-tabset-nav-primary a[href$="#Root_' + tab + '"]'
        );
        if (nav) {
            nav.click();
        }
    });

    // --- Confirm money-moving actions ---------------------------------------------------------------
    // A control carrying data-oa-confirm="message" (the Payments-tab Refund / Capture / Void buttons) asks
    // for confirmation before it fires. Capture phase + stopImmediatePropagation so this runs BEFORE the
    // GridField entwine handler that would otherwise submit the action.
    global.document.addEventListener('click', function (e) {
        var trigger = e.target.closest && e.target.closest('[data-oa-confirm]');
        if (!trigger) {
            return;
        }
        var message = trigger.getAttribute('data-oa-confirm');
        if (message && !global.confirm(message)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }, true);

    // --- Open a document in a new tab -----------------------------------------------------------------
    // A Documents-panel row (a.oa-doc) opens the document's CMS edit page with the Preview tab (…#Root_Preview)
    // in a new tab. Two admin behaviours fight this: (1) the admin's own JS rewrites the *href* of any
    // #Root_-containing link to "<currentURL>#Root_" (it treats it as a tab deep-link on the CURRENT form), so
    // we keep the real destination in data-oa-doc-href, which it does not touch; (2) left to the admin a click
    // would be hijacked as that tab switch. We bind on WINDOW in the capture phase (before the admin's handlers),
    // stopImmediatePropagation to suppress them, and window.open the pristine URL in a fresh tab that honours
    // #Root_Preview.
    global.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('a.oa-doc[data-oa-doc-href]');
        if (!link) {
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        global.open(link.getAttribute('data-oa-doc-href'), '_blank', 'noopener');
    }, true);

    var $ = global.jQuery;
    if (!$ || !$.entwine) {
        return;
    }

    // --- Reload the whole order panel after a money-moving payments action ------------------------------
    // A Refund / Capture / Void on the Payments grid changes more than the grid: it posts to the ledger and
    // issues a credit memo. The grid's own AJAX only re-renders the grid, and the admin ignores the response's
    // X-Reload header for a GridField action — so when OrderPaymentActions tags a successful action with
    // X-Reload, reload the current panel via entwine so the Ledger / Documents tabs + summary update too.
    $(global.document).ajaxComplete(function (event, xhr, settings) {
        try {
            var url = settings && settings.url ? settings.url : '';
            if (url.indexOf('OrderPaymentManagement') !== -1 && xhr.getResponseHeader('X-Reload')) {
                // The panel-reload methods live in entwine's "ss" namespace, so they are reached via
                // .entwine('.ss') — a bare $('.cms-container').reloadCurrentPanel() is undefined.
                $('.cms-container').entwine('.ss').reloadCurrentPanel();
            }
        } catch (e) {
            // no-op: a failed reload must never break the action's own result
        }
    });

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

        // --- In-panel Activity actions (Add note / pin) --------------------------------------------
        // The Activity composer's "Add note" and each entry's pin are real submit buttons named
        // action_doCustomAction[...], but they live in the form BODY, not the action toolbar, so the
        // admin's own clicked-button tracking does not pick them up. Prevent the native submit and
        // re-trigger it passing the clicked button (exactly how cms-actions routes its gridfieldsaveall
        // button): the admin then serialises the form WITH this button's name/value, cms-actions'
        // doCustomAction forwards to the record handler, and the edit form re-renders with the new feed.
        $('.order-admin button.oa-submit').entwine({
            onclick: function (e) {
                e.preventDefault();
                var form = this.parents('form');
                // A pin button targets a specific log entry. The admin's submit does not reliably carry a
                // <button>'s value attribute, so stash the target id in the always-submitted hidden field
                // (OrderAdminPinId) which the doOrderAdminTogglePin handler reads.
                var pinId = this.attr('data-oa-pin-id');
                if (typeof pinId !== 'undefined' && pinId !== false && pinId !== '') {
                    form.find('input[name="OrderAdminPinId"]').val(pinId);
                }
                form.trigger('submit', [this]);
            }
        });
    });
})(window);
