<%-- Payment summary strip (inside the Payments card) — FUNCTIONAL.
     Reproduces the v4 .oa-paysum row: Paid · progress · Outstanding · a settled/partial badge,
     driven by the order's real captured-paid / outstanding figures. Rendered on the Order scope. --%>
<div class="oa-paysum">
    <div class="oa-paysum__kv oa-paysum__kv--paid">
        <span class="oa-eyebrow"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAID "Paid" %></span>
        <span class="v">$TotalPaid.Nice</span>
    </div>
    <div class="oa-progress" title="$OrderAdminPaidPercent%">
        <div class="oa-progress__bar" style="width:{$OrderAdminPaidPercent}%"></div>
    </div>
    <div class="oa-paysum__kv oa-paysum__kv--settled">
        <span class="oa-eyebrow"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.OUTSTANDING "Outstanding" %></span>
        <span class="v">$TotalOutstanding.Nice</span>
    </div>
    <span class="badge ss-badge ss-badge--$OrderAdminPaymentToken"><% if $TotalOutstanding %>$OrderAdminPaymentLabel<% else %><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.SETTLED_LABEL "Settled" %><% end_if %></span>
</div>
