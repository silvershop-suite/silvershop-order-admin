<%-- Summary / info card (left rail, headless flush panel) — FUNCTIONAL.
     Reproduces the v4 design's info block + full-width totals strip, driven by the order's real data.
     Status / payment / fulfilment badges use the cms-ui ss-badge + a derived token and Lucide glyph. --%>
<div class="oa-summary__id">
    <div class="oa-ref"><i class="ss-icon ss-icon-receipt"></i>$Reference</div>
    <div class="oa-meta">
        <span><i class="ss-icon ss-icon-clock"></i><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PLACED "Placed" %> $Placed.Nice<% if $Placed.Ago %> <span class="oa-muted">($Placed.Ago)</span><% end_if %></span>
        <% if $Locale || $Currency %><span><i class="ss-icon ss-icon-globe"></i><% if $Locale %>$Locale<% end_if %><% if $Locale && $Currency %> &middot; <% end_if %><% if $Currency %>$Currency<% end_if %></span><% end_if %>
        <% if $OrderAdminStorefrontLink %><a href="$OrderAdminStorefrontLink" target="_blank" rel="noopener"><i class="ss-icon ss-icon-external-link"></i><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.VIEW_ON_SITE "View order on site" %></a><% end_if %>
    </div>
    <div class="oa-badges">
        <span class="oa-kv-badge">
            <span class="lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.STATUS "Status" %></span>
            <span class="badge ss-badge ss-badge--$OrderAdminStatusToken"><i class="ss-icon ss-badge__icon ss-icon-$OrderAdminStatusGlyph"></i>$StatusI18N</span>
        </span>
        <span class="oa-kv-badge">
            <span class="lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAYMENT "Payment" %></span>
            <span class="badge ss-badge ss-badge--$OrderAdminPaymentToken"><i class="ss-icon ss-badge__icon ss-icon-$OrderAdminPaymentGlyph"></i>$OrderAdminPaymentLabel</span>
        </span>
        <span class="oa-kv-badge">
            <span class="lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.FULFILMENT "Fulfilment" %></span>
            <span class="badge ss-badge ss-badge--$OrderAdminFulfilmentToken"><i class="ss-icon ss-badge__icon ss-icon-$OrderAdminFulfilmentGlyph"></i>$OrderAdminFulfilmentLabel</span>
        </span>
    </div>
</div>
<div class="oa-money">
    <div class="oa-money__cell">
        <div class="oa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.SUBTOTAL "Subtotal" %></div>
        <div class="oa-money__val">$SubTotal.Nice</div>
        <div class="oa-money__sub"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.BEFORE_ADJUSTMENTS "before adjustments" %></div>
    </div>
    <div class="oa-money__cell">
        <div class="oa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.TOTAL "Total" %></div>
        <div class="oa-money__val">$Total.Nice</div>
        <% if $Currency %><div class="oa-money__sub">$Currency</div><% end_if %>
    </div>
    <div class="oa-money__cell oa-money__cell--paid">
        <div class="oa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAID "Paid" %></div>
        <div class="oa-money__val">$TotalPaid.Nice</div>
        <div class="oa-money__sub">$OrderAdminPaymentLabel</div>
    </div>
    <div class="oa-money__cell oa-money__cell--settled">
        <div class="oa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.OUTSTANDING "Outstanding" %></div>
        <div class="oa-money__val">$TotalOutstanding.Nice</div>
        <div class="oa-money__sub"><% if $TotalOutstanding %><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.OPEN "open" %><% else %><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.SETTLED "settled" %><% end_if %></div>
    </div>
    <div class="oa-money__cell">
        <div class="oa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.ITEMS "Items" %></div>
        <div class="oa-money__val">$Items.Count</div>
    </div>
</div>
