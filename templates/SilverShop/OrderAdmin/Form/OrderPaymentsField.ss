<%-- Payments (left rail), live from Order->Payments(). Component:
     {@see SilverShop\OrderAdmin\Form\OrderPaymentsField}. Dynamic twin of Includes/OrderPayments.ss (frozen
     under Mockup/ for the dev A/B). The head is the field's own scope; each row is a real payment with a
     status badge + matching row tint, and the FUNCTIONAL payment-summary strip is rendered on `$Order`. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-credit-card ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.TITLE "Payments" %></h2>
        <span class="ss-panel__count">$CountLabel</span>
    </div>
    <div class="ss-panel__actions">
        <% if $HasPayments %><a class="btn btn-sm btn-outline-secondary" href="#" data-oa-tab="Payments"><i class="ss-icon ss-icon-rotate-ccw"></i><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.MANAGE "Manage" %></a><% end_if %>
        <a class="btn btn-sm btn-outline-secondary" href="#" data-oa-tab="Ledger"><i class="ss-icon ss-icon-history"></i><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.LEDGER "Ledger" %></a>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <% if $HasPayments %>
    <table class="oa-table ss-grid-colored-rows">
        <thead>
            <tr>
                <th><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.COL_GATEWAY "Gateway" %></th>
                <th><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.COL_REFERENCE "Reference" %></th>
                <th><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.COL_STATUS "Status" %></th>
                <th class="num"><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.COL_AMOUNT "Amount" %></th>
                <th class="shrink"></th>
            </tr>
        </thead>
        <tbody>
            <% loop $Payments %>
            <tr class="$RowClass">
                <td><span class="oa-gateway"><i class="ss-icon ss-icon-credit-card"></i>$GatewayTitle</span></td>
                <td><% if $Identifier %><span class="oa-ref-mono">$Identifier</span><% end_if %><div class="oa-item__sub">$CreatedNice</div></td>
                <td><span class="badge ss-badge ss-badge--$BadgeToken">$StatusLabel</span></td>
                <td class="num">$MoneyNice</td>
                <%-- Refund action returns here wired to the Payments management tab (omnipay RefundService); it must never point at the read-only Ledger. --%>
                <td class="shrink"></td>
            </tr>
            <% end_loop %>
        </tbody>
    </table>
    <% else %>
    <div class="oa-empty"><%t SilverShop\OrderAdmin\Form\OrderPaymentsField.NONE "No payments yet." %></div>
    <% end_if %>
    <% with $Order %><% include SilverShop\OrderAdmin\Includes\OrderPaymentSummary %><% end_with %>
</div>
