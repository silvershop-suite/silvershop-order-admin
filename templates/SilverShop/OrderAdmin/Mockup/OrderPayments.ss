<%-- Payments (left rail) — STATIC table (Phase 1) + the FUNCTIONAL payment-summary strip include.
     Phase 2 swaps the table for the relocated omnipay Payments GridField (refund / capture row actions). --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-credit-card ss-panel__icon"></i>
        <h2 class="ss-panel__title">Payments</h2>
        <span class="ss-panel__count">1 payment &middot; settled</span>
    </div>
    <div class="ss-panel__actions">
        <a class="btn btn-sm btn-outline-secondary" href="#Root_Ledger"><i class="ss-icon ss-icon-history"></i>Ledger</a>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <table class="oa-table ss-grid-colored-rows">
        <thead>
            <tr><th>Gateway</th><th>Reference</th><th>Status</th><th class="num">Amount</th><th class="shrink"></th></tr>
        </thead>
        <tbody>
            <tr class="ss-grid-row--success">
                <td><span class="oa-gateway"><i class="ss-icon ss-icon-credit-card"></i>iDEAL</span><div class="oa-item__sub">Mollie</div></td>
                <td><span class="oa-ref-mono">tr_WDqYK6vllg</span><div class="oa-item__sub">11 Oct 2026, 14:33</div></td>
                <td><span class="badge ss-badge ss-badge--success">Captured</span></td>
                <td class="num">€185,15</td>
                <td class="shrink"><a href="#">Refund…</a></td>
            </tr>
        </tbody>
    </table>
    <% include SilverShop\OrderAdmin\Includes\OrderPaymentSummary %>
</div>
