<div class="ssoa-paysummary">
    <div class="ssoa-paysummary__head">
        <%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAYMENT_SUMMARY "Payment summary" %>
    </div>
    <div class="ssoa-paysummary__row">
        <span class="ssoa-paysummary__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.SUBTOTAL "Subtotal" %></span>
        <span class="ssoa-paysummary__val">$SubTotal.Nice</span>
    </div>
    <div class="ssoa-paysummary__row ssoa-paysummary__row--total">
        <span class="ssoa-paysummary__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.TOTAL "Total" %></span>
        <span class="ssoa-paysummary__val">$Total.Nice</span>
    </div>
    <div class="ssoa-paysummary__row ssoa-paysummary__row--paid">
        <span class="ssoa-paysummary__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.PAID "Paid" %></span>
        <span class="ssoa-paysummary__val">$TotalPaid.Nice</span>
    </div>
    <div class="ssoa-paysummary__row ssoa-paysummary__row--outstanding">
        <span class="ssoa-paysummary__lbl"><%t SilverShop\OrderAdmin\Extension\OrderAdminExtension.OUTSTANDING "Outstanding" %></span>
        <span class="ssoa-paysummary__val">$TotalOutstanding.Nice</span>
    </div>
</div>
