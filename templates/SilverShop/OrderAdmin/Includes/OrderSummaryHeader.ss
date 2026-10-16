<div class="ssoa-summary ssoa-status-$OrderAdminStatusClass">
    <div class="ssoa-summary__top">
        <div class="ssoa-ref">
            <span class="ssoa-ref__no">$Reference</span>
            <span class="ssoa-ref__meta">
                <%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PLACED "Placed" %> $Placed.Nice
                <% if $Locale %><span class="ssoa-dot">&middot;</span> $Locale<% end_if %>
                <% if $Currency %><span class="ssoa-dot">&middot;</span> $Currency<% end_if %>
                <% if $OrderAdminStorefrontLink %><span class="ssoa-dot">&middot;</span> <a href="$OrderAdminStorefrontLink" target="_blank" rel="noopener"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.VIEW_ON_SITE "View order on site" %></a><% end_if %>
            </span>
        </div>

        <div class="ssoa-pills">
            <span class="ssoa-pill ssoa-pill--status ssoa-pill--$OrderAdminStatusClass">
                <span class="ssoa-pill__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.STATUS "Status" %></span> <span class="ssoa-pill__val">$StatusI18N</span>
            </span>
            <span class="ssoa-pill ssoa-pill--$OrderAdminPaymentClass">
                <span class="ssoa-pill__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAYMENT "Payment" %></span> $OrderAdminPaymentLabel
            </span>
            <span class="ssoa-pill ssoa-pill--$OrderAdminFulfilmentClass">
                <span class="ssoa-pill__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.FULFILMENT "Fulfilment" %></span> $OrderAdminFulfilmentLabel
            </span>
        </div>

        <div class="ssoa-customer">
            <span class="ssoa-customer__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.CUSTOMER "Customer" %></span>
            <span class="ssoa-customer__name">$Name</span>
            <% if $LatestEmail %><a class="ssoa-customer__email" href="mailto:$LatestEmail">$LatestEmail</a><% end_if %>
            <% if $Member.Exists %><span class="ssoa-tag"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.MEMBER "Member" %> #$Member.ID</span><% end_if %>
        </div>
    </div>

    <div class="ssoa-money">
        <div class="ssoa-money__cell">
            <span class="ssoa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.SUBTOTAL "Subtotal" %></span>
            <span class="ssoa-money__val">$SubTotal.Nice</span>
        </div>
        <div class="ssoa-money__cell ssoa-money__cell--total">
            <span class="ssoa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.TOTAL "Total" %></span>
            <span class="ssoa-money__val">$Total.Nice</span>
        </div>
        <div class="ssoa-money__cell ssoa-money__cell--paid">
            <span class="ssoa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAID "Paid" %></span>
            <span class="ssoa-money__val">$TotalPaid.Nice</span>
        </div>
        <div class="ssoa-money__cell ssoa-money__cell--outstanding">
            <span class="ssoa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.OUTSTANDING "Outstanding" %></span>
            <span class="ssoa-money__val">$TotalOutstanding.Nice</span>
        </div>
        <div class="ssoa-money__cell">
            <span class="ssoa-money__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.ITEMS "Items" %></span>
            <span class="ssoa-money__val">$Items.Count</span>
        </div>
    </div>
</div>
