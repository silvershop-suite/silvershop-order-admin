<%-- Line items (left rail) — STATIC (Phase 1): the styled read-only items table from v4. Phase 2 swaps
     the table body for the real Items GridField (editable qty on a Cart, read-only once placed). --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-package ss-panel__icon"></i>
        <h2 class="ss-panel__title">Line items</h2>
        <span class="ss-panel__count">2 lines &middot; 3 items</span>
    </div>
    <div class="ss-panel__actions">
        <span class="badge ss-badge ss-badge--neutral">Placed &middot; read-only</span>
        <a class="btn btn-sm btn-outline-secondary" href="#Root_Adjustments"><i class="ss-icon ss-icon-percent"></i>Adjustments</a>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <table class="oa-table">
        <thead>
            <tr><th class="shrink"></th><th>Product</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
            <tr>
                <td class="shrink"><span class="oa-thumb" style="background:linear-gradient(135deg,#8a9a6a,#5e6d42)"></span></td>
                <td>
                    <div class="oa-item__title"><a href="#">Wollen overshirt — Linberg</a></div>
                    <div class="oa-item__sub">Olijf &middot; maat M</div>
                    <div class="oa-item__sku">SKU LB-WOS-OL-M</div>
                </td>
                <td class="num">€129,00</td>
                <td class="num"><span class="oa-qty">1</span></td>
                <td class="num">€129,00</td>
            </tr>
            <tr>
                <td class="shrink"><span class="oa-thumb" style="background:linear-gradient(135deg,#5b6168,#33383e)"></span></td>
                <td>
                    <div class="oa-item__title"><a href="#">Merino muts</a></div>
                    <div class="oa-item__sub">Antraciet</div>
                    <div class="oa-item__sku">SKU LB-BEA-CH</div>
                </td>
                <td class="num">€34,50</td>
                <td class="num"><span class="oa-qty">2</span></td>
                <td class="num">€69,00</td>
            </tr>
        </tbody>
        <tfoot>
            <tr><td colspan="4" class="num">Subtotal</td><td class="num">€198,00</td></tr>
            <tr><td colspan="4" class="num"><i class="ss-icon ss-icon-ticket"></i>Discount — WELKOM10 (10%)</td><td class="num">−€19,80</td></tr>
            <tr><td colspan="4" class="num"><i class="ss-icon ss-icon-truck"></i>Shipping — PostNL Standaard</td><td class="num">€6,95</td></tr>
            <tr><td colspan="4" class="num"><i class="ss-icon ss-icon-percent"></i>BTW 21% (included)</td><td class="num">€32,13</td></tr>
            <tr class="total"><td colspan="4" class="num">Total <small>EUR</small></td><td class="num">€185,15</td></tr>
        </tfoot>
    </table>
</div>
