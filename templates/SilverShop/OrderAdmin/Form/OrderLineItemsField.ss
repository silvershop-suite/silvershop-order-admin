<%-- Line items (left rail), live from Order->Items() + Modifiers(). Component:
     {@see SilverShop\OrderAdmin\Form\OrderLineItemsField}.. The head is the field's own scope; the table is rendered with
     `<% with $Order %>` so it uses SilverShop's native item / modifier / totals accessors (correct currency
     + negative-amount formatting), mirroring core's OrderAdmin_Content_ItemLine + _SubTotals. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-package ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.TITLE "Line items" %></h2>
        <span class="ss-panel__count">$CountLabel</span>
    </div>
    <div class="ss-panel__actions">
        <% if $IsPlaced %><span class="badge ss-badge ss-badge--neutral"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.READONLY "Placed · read-only" %></span><% end_if %>
        <a class="btn btn-sm btn-outline-secondary" href="#" data-oa-tab="Adjustments"><i class="ss-icon ss-icon-percent"></i><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.ADJUSTMENTS "Adjustments" %></a>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <% with $Order %>
    <table class="oa-table">
        <thead>
            <tr>
                <th class="shrink"></th>
                <th><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.COL_PRODUCT "Product" %></th>
                <th class="num"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.COL_UNIT "Unit price" %></th>
                <th class="num"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.COL_QTY "Qty" %></th>
                <th class="num"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.COL_TOTAL "Total" %></th>
            </tr>
        </thead>
        <tbody>
            <% loop $Items %>
            <tr>
                <td class="shrink"><% if $Buyable && $Buyable.Image %><img class="oa-thumb" src="$Buyable.Image.Fill(32,32).URL" alt=""><% else %><span class="oa-thumb" style="background:#eef0f4"></span><% end_if %></td>
                <td>
                    <div class="oa-item__title"><% if $Link %><a href="$Link" target="_blank" rel="noopener">$TableTitle</a><% else %>$TableTitle<% end_if %></div>
                    <% if $SubTitle %><div class="oa-item__sub">$SubTitle</div><% end_if %>
                    <%-- personal text (silvershop-suite/personalisation): what to make --%>
                    <% if $IsPersonalised %><ul class="oa-item__personal"><% loop $PersonalisationSummary %><li><span class="oa-item__personal-label">$Label:</span> $Value</li><% end_loop %></ul><% end_if %>
                    <%-- rows other modules add (updateOrderAdminLineDetails), such as the attendees of a booking --%>
                    <% if $OrderAdminLineDetails %><ul class="oa-item__personal oa-item__details"><% loop $OrderAdminLineDetails %><li><span class="oa-item__personal-label">$Label:</span> $Value</li><% end_loop %></ul><% end_if %>
                    <% if $Buyable.InternalItemID %><div class="oa-item__sku">SKU $Buyable.InternalItemID</div><% end_if %>
                </td>
                <td class="num">$UnitPrice.Nice</td>
                <td class="num"><span class="oa-qty">$Quantity</span></td>
                <td class="num">$Total.Nice</td>
            </tr>
            <% end_loop %>
        </tbody>
        <tfoot>
            <tr><td colspan="4" class="num"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.SUBTOTAL "Subtotal" %></td><td class="num">$SubTotal.Nice</td></tr>
            <% loop $Modifiers %>
                <% if $ShowInTable %><tr><td colspan="4" class="num">$TableTitle</td><td class="num">$TableValue.Nice</td></tr><% end_if %>
            <% end_loop %>
            <tr class="total"><td colspan="4" class="num"><%t SilverShop\OrderAdmin\Form\OrderLineItemsField.TOTAL "Total" %> <small>$Currency</small></td><td class="num">$Total.Nice</td></tr>
        </tfoot>
    </table>
    <% end_with %>
</div>
